<?php

declare(strict_types=1);

namespace Naluz\Tests\Http;

use Naluz\Database\Migrations\Migration;
use Naluz\Database\Schema\Schema;
use Naluz\Tests\TestCase;

/** On Supabase the REST API would publish every table to the roles anon and authenticated; the migration closes that, and does nothing elsewhere. */
final class SupabaseHardeningMigrationTest extends TestCase
{
    private function migration(): Migration
    {
        return require dirname(__DIR__, 2) . '/database/migrations/2026_12_02_000021_secure_tables_on_supabase.php';
    }

    private function rowSecurity(string $table): bool
    {
        return (bool) ($this->db()->selectOne('SELECT relrowsecurity AS on FROM pg_class WHERE oid = ?::regclass', [$table], true)['on'] ?? false);
    }

    public function testItChangesNothingWithoutTheSupabaseRoles(): void
    {
        $this->migration()->up(new Schema($this->db())); // the suite's database has no `anon` role: must be a no-op, on any driver
        $this->addToAssertionCount(1);

        if ($this->db()->driver() === 'pgsql') {
            $this->assertFalse($this->rowSecurity('users'), 'row level security stays off on a database that is not Supabase');
        }
    }

    public function testOnSupabaseItClosesTheTablesToTheApiRolesAndKeepsTheAppWorking(): void
    {
        if ($this->db()->driver() !== 'pgsql') {
            $this->markTestSkipped('Supabase is PostgreSQL.');
        }
        $this->db()->beginTransaction();
        try {
            try {
                $this->db()->statement('CREATE ROLE anon NOLOGIN');
                $this->db()->statement('CREATE ROLE authenticated NOLOGIN');
            } catch (\Throwable) {
                $this->markTestSkipped('This test user cannot create roles; the statements are checked on the Supabase project itself.');
            }
            // what Supabase does to every new table
            $this->db()->statement('GRANT SELECT, INSERT, UPDATE, DELETE ON users, pages, sessions TO anon, authenticated');
            $this->assertTrue((bool) $this->db()->selectOne("SELECT has_table_privilege('anon', 'users', 'SELECT') AS ok", [], true)['ok'], 'the roles can read before');

            $this->migration()->up(new Schema($this->db()));

            foreach (['users', 'pages', 'orders', 'sessions', 'migrations'] as $table) {
                $this->assertTrue($this->rowSecurity($table), "{$table}: row level security on");
                foreach (['anon', 'authenticated'] as $role) {
                    $this->assertFalse((bool) $this->db()->selectOne('SELECT has_table_privilege(?, ?, ?) AS ok', [$role, $table, 'SELECT'], true)['ok'], "{$table}: {$role} cannot read");
                    $this->assertFalse((bool) $this->db()->selectOne('SELECT has_table_privilege(?, ?, ?) AS ok', [$role, $table, 'INSERT'], true)['ok'], "{$table}: {$role} cannot write");
                }
            }
            $this->assertFalse((bool) $this->db()->selectOne("SELECT has_sequence_privilege('anon', 'users_id_seq', 'USAGE') AS ok", [], true)['ok'], 'sequences closed too');

            // a table made afterwards by the same role is closed to the roles from the start
            $this->db()->statement('CREATE TABLE zz_later (id integer)');
            $this->assertFalse((bool) $this->db()->selectOne("SELECT has_table_privilege('anon', 'zz_later', 'SELECT') AS ok", [], true)['ok']);

            // the app's own role keeps working
            $this->assertSame(0, (int) $this->db()->selectOne('SELECT COUNT(*) AS n FROM users', [], true)['n']);
        } finally {
            $this->db()->rollBack();
        }
        $this->assertFalse($this->rowSecurity('users'), 'rolled back: the suite database is as it was');
    }
}
