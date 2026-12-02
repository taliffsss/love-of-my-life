<?php

declare(strict_types=1);

namespace App\Support;

use Naluz\Database\Connection;
use Naluz\Database\QueryException;

/**
 * Sessions kept in the database (`sessions` table), for hosts whose containers keep nothing between requests (Vercel): the file driver
 * would lose every session when an instance is replaced or when a second one starts. Switched on with SESSION_DRIVER=database; the
 * default driver, `file`, is unchanged.
 *
 * Same rules as the framework's file handler: a session untouched for `$lifetime` seconds is gone (the expiry slides with use), and the
 * payload is the Store's JSON text. Two things differ, both to save database round trips:
 *  - a session that did not change is written again only once a minute (the sliding expiry is exact to the minute, not to the second);
 *  - expired rows are removed by about one write in a hundred, since nothing else calls gc().
 */
final class DatabaseSessionHandler implements \SessionHandlerInterface
{
    /** A session whose data did not change is touched again after this many seconds. */
    public const REFRESH_AFTER = 60;
    /** Roughly one write in this many also deletes the expired sessions. */
    public const GC_ONE_IN = 100;

    /** @var array<string,array{0:string,1:int}> payload and last_activity as read, per session id */
    private array $seen = [];
    /** @var \Closure():int */
    private readonly \Closure $clock;

    /** @param (\Closure():int)|null $clock */
    public function __construct(private readonly Connection $db, private readonly int $lifetime = 7200, ?\Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        // the primary connection: a session written a moment ago must be seen even when reads go to a replica
        $row = $this->db->selectOne('SELECT payload, last_activity FROM sessions WHERE id = ?', [$id], true);
        if ($row === null || (int) $row['last_activity'] < $this->now() - $this->lifetime) {
            return '';
        }
        $this->seen[$id] = [(string) $row['payload'], (int) $row['last_activity']];
        return (string) $row['payload'];
    }

    public function write(string $id, string $data): bool
    {
        $now = $this->now();
        if (isset($this->seen[$id]) && $this->seen[$id][0] === $data && $now - $this->seen[$id][1] < self::REFRESH_AFTER) {
            return true;
        }
        if ($this->db->affecting('UPDATE sessions SET payload = ?, last_activity = ? WHERE id = ?', [$data, $now, $id]) === 0) {
            try {
                $this->db->statement('INSERT INTO sessions (id, payload, last_activity) VALUES (?, ?, ?)', [$id, $data, $now]);
            } catch (QueryException) {
                // a parallel request of the same browser inserted this id between our UPDATE and INSERT, or MySQL counted an identical row as 0 changes
                $this->db->affecting('UPDATE sessions SET payload = ?, last_activity = ? WHERE id = ?', [$data, $now, $id]);
            }
        }
        $this->seen[$id] = [$data, $now];
        if (random_int(1, self::GC_ONE_IN) === 1) {
            $this->gc($this->lifetime);
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        unset($this->seen[$id]);
        $this->db->affecting('DELETE FROM sessions WHERE id = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->db->affecting('DELETE FROM sessions WHERE last_activity < ?', [$this->now() - $max_lifetime]);
    }

    private function now(): int
    {
        return ($this->clock)();
    }
}
