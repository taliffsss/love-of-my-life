<?php

declare(strict_types=1);

namespace Naluz\Tests\Http;

use App\Models\User;
use App\Services\AccountPassword;
use Naluz\Tests\TestCase;

/** bin/reset-password.php: the operator sets a new password on an existing account, e.g. the administrator after the accounts were copied to a new database. */
final class AccountPasswordTest extends TestCase
{
    private function admin(): User
    {
        $admin = $this->makeUser('admin@example.com', 'the old password');
        $admin->forceFill(['is_admin' => true])->save();
        return $admin;
    }

    private function fresh(User $user): User
    {
        return User::query()->withoutCache()->useWritePdo()->find($user->id);
    }

    public function testTheNewPasswordSignsInAndTheOldOneNoLonger(): void
    {
        $admin = $this->admin();
        $result = $this->app->make(AccountPassword::class)->set('admin@example.com', 'a brand new password');

        $this->assertSame(['id' => (int) $admin->id, 'is_admin' => true, 'active' => true], $result);
        $stored = (string) $this->fresh($admin)->getRawAttributes()['password'];
        $this->assertNotSame('a brand new password', $stored, 'stored hashed');
        $this->assertStringStartsWith('$', $stored);

        $old = $this->form('POST', '/login', ['_token' => $this->csrf('/login'), 'email' => 'admin@example.com', 'password' => 'the old password']);
        $this->assertNotSame('/dashboard', $old->getHeaderLine('Location'), 'the old password is refused');
        $this->signIn($admin, 'a brand new password');
        $this->assertSame(200, $this->get('/dashboard')->getStatusCode());
    }

    public function testOnlyThePasswordChanges(): void
    {
        $admin = $this->admin();
        $other = $this->makeUser('other@example.com', 'other password 1');
        $before = $this->fresh($admin)->getRawAttributes();

        $this->app->make(AccountPassword::class)->set('  Admin@Example.COM ', 'a brand new password');

        $after = $this->fresh($admin)->getRawAttributes();
        $this->assertTrue((bool) $after['is_admin'], 'still an administrator');
        foreach (['name', 'email', 'status', 'created_at', 'intended_plan'] as $column) {
            $this->assertSame($before[$column] ?? null, $after[$column] ?? null, $column);
        }
        $this->assertNotSame($before['password'], $after['password']);
        $this->signIn($other, 'other password 1'); // another account is untouched
    }

    public function testItClearsAPendingForgotPasswordCodeAndConfirmsTheEmail(): void
    {
        $user = $this->makeUser('late@example.com', 'the old password');
        $user->forceFill(['reset_code_hash' => str_repeat('a', 64), 'reset_expires_at' => new \DateTimeImmutable('+1 hour'), 'reset_attempts' => 3, 'email_verified_at' => null])->save();

        $this->app->make(AccountPassword::class)->set('late@example.com', 'a brand new password', new \DateTimeImmutable('2026-12-02 10:00:00'));

        $fresh = $this->fresh($user);
        $this->assertNull($fresh->reset_code_hash);
        $this->assertNull($fresh->reset_expires_at);
        $this->assertSame(0, $fresh->reset_attempts);
        $this->assertNotNull($fresh->email_verified_at, 'the operator vouches for the address');
    }

    public function testASuspendedAccountIsReportedAsNotActive(): void
    {
        $user = $this->makeUser('held@example.com', 'the old password');
        $user->forceFill(['status' => User::SUSPENDED, 'status_reason' => 'test'])->save();

        $result = $this->app->make(AccountPassword::class)->set('held@example.com', 'a brand new password');

        $this->assertFalse($result['active'], 'the password changes but the status does not: the script says it still cannot sign in');
        $this->assertSame(User::SUSPENDED, $this->fresh($user)->status);
    }

    /** @return iterable<string,array{string,string,class-string<\Throwable>}> */
    public static function refusals(): iterable
    {
        yield 'password too short' => ['admin@example.com', 'short pass', \InvalidArgumentException::class];
        yield 'not an e-mail address' => ['not-an-email', 'a brand new password', \InvalidArgumentException::class];
        yield 'empty e-mail' => ['', 'a brand new password', \InvalidArgumentException::class];
        yield 'no such account' => ['nobody@example.com', 'a brand new password', \DomainException::class];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusals')]
    public function testItRefusesWhatItCannotDoAndChangesNothing(string $email, string $password, string $exception): void
    {
        $admin = $this->admin();
        $before = (string) $this->fresh($admin)->getRawAttributes()['password'];

        $this->expectException($exception);
        try {
            $this->app->make(AccountPassword::class)->set($email, $password);
        } finally {
            $this->assertSame($before, (string) $this->fresh($admin)->getRawAttributes()['password']);
        }
    }

    public function testADeletedAccountIsNotBroughtBack(): void
    {
        $user = $this->makeUser('gone@example.com', 'the old password');
        $user->delete();

        $this->expectException(\DomainException::class);
        $this->app->make(AccountPassword::class)->set('gone@example.com', 'a brand new password');
    }

    public function testTheScriptTakesThePasswordFromTheEnvironmentNeverFromTheCommandLine(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2) . '/bin/reset-password.php');
        $this->assertStringContainsString("getenv('NEW_PASSWORD')", $script);
        $this->assertStringContainsString('count($argv) !== 2', $script, 'one argument only: the e-mail');
        $this->assertStringNotContainsString('$argv[2]', $script);
        $this->assertStringNotContainsString('echo $password', $script);
    }
}
