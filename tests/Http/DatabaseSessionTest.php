<?php

declare(strict_types=1);

namespace Naluz\Tests\Http;

use App\Support\DatabaseSessionHandler;
use Naluz\Session\Store;
use Naluz\Tests\TestCase;

/** SESSION_DRIVER=database: sessions live in the `sessions` table, so a host that keeps no files between requests (Vercel) keeps its logins. */
final class DatabaseSessionTest extends TestCase
{
    private int $time = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->time = time(); // the app's own handler reads the real clock; the tests move this one
    }

    protected function configOverrides(): array
    {
        return ['session.driver' => 'database'] + parent::configOverrides();
    }

    private function handler(int $lifetime = 7200): DatabaseSessionHandler
    {
        return new DatabaseSessionHandler($this->db(), $lifetime, fn (): int => $this->time);
    }

    private function row(string $id): ?array
    {
        return $this->db()->selectOne('SELECT payload, last_activity FROM sessions WHERE id = ?', [$id], true);
    }

    public function testASessionIsWrittenAndReadBackByAnotherInstance(): void
    {
        $id = Store::newId();
        $this->assertTrue($this->handler()->write($id, '{"user_id":7}'));

        $this->assertSame('{"user_id":7}', $this->handler()->read($id), 'a new instance (a new container) sees it');
        $this->assertSame('', $this->handler()->read(Store::newId()), 'an unknown id is an empty session');
    }

    public function testASessionExpiresAfterItsLifetimeOfNoUse(): void
    {
        $id = Store::newId();
        $this->handler()->write($id, '{"a":1}');

        $this->time += 7200;
        $this->assertSame('{"a":1}', $this->handler()->read($id), 'exactly the lifetime: still valid, like the file handler');
        $this->time += 1;
        $this->assertSame('', $this->handler()->read($id), 'one second more: gone');
    }

    public function testChangedDataIsSavedAtOnceAndUnchangedDataOnlyOncePerMinute(): void
    {
        $id = Store::newId();
        $this->handler()->write($id, '{"a":1}');
        $started = $this->time;

        $session = $this->handler();
        $session->read($id);
        $this->time += 30;
        $session->write($id, '{"a":1}');
        $this->assertSame($started, (int) $this->row($id)['last_activity'], 'unchanged, 30 s later: no write');

        $this->time += 30;
        $session->write($id, '{"a":1}');
        $this->assertSame($started + 60, (int) $this->row($id)['last_activity'], 'unchanged, a minute later: the expiry slides');

        $this->time += 5;
        $session->write($id, '{"a":2}');
        $this->assertSame('{"a":2}', $this->row($id)['payload'], 'changed data is saved immediately');
        $this->assertSame($started + 65, (int) $this->row($id)['last_activity']);
    }

    public function testASessionThatIsUsedKeepsSlidingPastItsFirstLifetime(): void
    {
        $id = Store::newId();
        $this->handler()->write($id, '{"a":1}');
        for ($i = 0; $i < 4; $i++) {
            $this->time += 3600; // an hour between visits: longer than a minute, shorter than the lifetime
            $session = $this->handler();
            $this->assertSame('{"a":1}', $session->read($id), 'still signed in on visit ' . ($i + 1));
            $session->write($id, '{"a":1}');
        }
    }

    public function testWritingTheSameNewIdTwiceKeepsOneRow(): void
    {
        $id = Store::newId();
        $this->handler()->write($id, '{"a":1}');
        $this->handler()->write($id, '{"a":2}'); // a second container that never read it: UPDATE finds the row

        $this->assertSame(1, (int) $this->db()->selectOne('SELECT COUNT(*) AS n FROM sessions WHERE id = ?', [$id], true)['n']);
        $this->assertSame('{"a":2}', $this->row($id)['payload']);
    }

    public function testDestroyRemovesTheSession(): void
    {
        $id = Store::newId();
        $handler = $this->handler();
        $handler->write($id, '{"a":1}');
        $handler->destroy($id);

        $this->assertNull($this->row($id));
        $this->assertSame('', $this->handler()->read($id));
    }

    public function testCleanUpRemovesOnlyTheExpiredSessions(): void
    {
        $old = Store::newId();
        $fresh = Store::newId();
        $this->handler()->write($old, '{"a":1}');
        $this->time += 7000;
        $this->handler()->write($fresh, '{"a":1}');
        $this->time += 400; // $old is now 7400 s idle, $fresh 400 s

        $this->assertSame(1, $this->handler()->gc(7200));
        $this->assertNull($this->row($old));
        $this->assertNotNull($this->row($fresh));
    }

    public function testTheAppUsesTheDatabaseDriverAndAFreshStoreStillSeesTheLogin(): void
    {
        $user = $this->makeUser();
        $this->signIn($user);
        $this->assertSame(200, $this->get('/dashboard')->getStatusCode(), 'signed in through the session cookie');

        $id = $this->cookies['naluz_session'];
        $this->assertNotNull($this->row($id), 'the session is a row in the sessions table, not a file');

        // what a second container does: a Store of its own, same database
        $fresh = new Store($this->handler());
        $fresh->start($id);
        $this->assertNotNull($fresh->all(), 'the data is read from the database');
        $this->assertNotSame([], $fresh->all(), 'the login is in it');
    }

    public function testSigningOutRemovesTheSessionRow(): void
    {
        $this->signIn($this->makeUser());
        $before = $this->cookies['naluz_session'];
        $this->assertNotNull($this->row($before));

        $this->submit('POST', '/logout');
        $this->assertNull($this->row($before), 'the old session id is gone from the table');
        $this->assertSame(302, $this->get('/dashboard')->getStatusCode(), 'and the dashboard asks to sign in again');
    }
}
