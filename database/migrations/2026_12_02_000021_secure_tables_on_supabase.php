<?php

declare(strict_types=1);

use Naluz\Database\Connection;
use Naluz\Database\Migrations\Migration;
use Naluz\Database\Schema\Schema;

// Supabase publishes every table of the `public` schema through its REST API to the roles `anon` and `authenticated` (the key in a browser
// is `anon`), and gives them access to every new table by default. This app reaches its database only through its own connection (the
// `postgres` role), never through that API, so on Supabase: take that access away from both roles for the tables and sequences that exist
// and for those created later by this role, and switch row level security on (no policies: nothing is readable through the API).
// The app's own role bypasses row level security, so nothing changes for it.
//
// A no-op everywhere else (DigitalOcean, local PostgreSQL, SQLite, MySQL): without the roles `anon` and `authenticated` there is nothing to take away.
// Tables added by a later migration get no access through the default privileges; run this file's statements again (docs: DEPLOY.md) to
// switch row level security on for them too and keep Supabase's security advisor quiet.
return new class extends Migration {
    public function up(Schema $schema): void
    {
        $db = app(Connection::class);
        if ($db->driver() !== 'pgsql') {
            return;
        }
        $roles = $db->selectOne("SELECT COUNT(*) AS n FROM pg_roles WHERE rolname IN ('anon', 'authenticated')", [], true);
        if ((int) ($roles['n'] ?? 0) !== 2) {
            return;
        }

        $g = $db->grammar();
        foreach (['TABLES', 'SEQUENCES', 'FUNCTIONS'] as $kind) {
            $db->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON {$kind} FROM anon, authenticated");
        }
        foreach ($db->select("SELECT tablename AS name FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename", [], true) as $row) {
            $table = $g->wrap((string) $row['name']);
            $db->statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            $db->statement("REVOKE ALL ON TABLE {$table} FROM anon, authenticated");
        }
        foreach ($db->select("SELECT sequencename AS name FROM pg_sequences WHERE schemaname = 'public' ORDER BY sequencename", [], true) as $row) {
            $db->statement('REVOKE ALL ON SEQUENCE ' . $g->wrap((string) $row['name']) . ' FROM anon, authenticated');
        }
    }

    public function down(Schema $schema): void
    {
        // never loosens the security again
    }
};
