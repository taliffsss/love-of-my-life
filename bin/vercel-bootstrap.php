#!/usr/bin/env php
<?php

/**
 * What the server's entrypoint (deploy/entrypoint.sh) does at every start, for the Vercel image (docker/vercel/entrypoint.sh):
 *   1. php naluz migrate            unless RUN_MIGRATIONS=false
 *   2. php bin/ensure-admin.php     when ADMIN_EMAIL and ADMIN_PASSWORD are set (it only ever creates)
 *   3. php bin/ensure-qa.php        when QA_EMAIL and QA_PASSWORD are set (the same)
 *
 * Vercel may start several containers at the same moment, so on PostgreSQL an advisory lock lets one of them do this at a time: the others wait
 * and then find nothing left to do. The lock belongs to this process's connection, which needs the SESSION pooler (port 5432) on Supabase.
 * As on the server, a failed migration stops the start (exit 1); a failed account is only reported.
 */

declare(strict_types=1);

use Naluz\Database\Connection;

const LOCK_WAIT_SECONDS = 60;

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

// a Preview deployment has no DB_* variables: it must still start, and must never migrate a database it was not given
if (trim((string) getenv('DB_HOST')) === '') {
    fwrite(STDERR, "bootstrap: DB_HOST is not set: no migrations and no accounts.\n");
    exit(0);
}

chdir(dirname(__DIR__));
$app = require __DIR__ . '/../bootstrap/app.php';
$app->registerErrorHandler();
$app->boot();

$lock = null;
// caught here: left to the application's error handler an unreachable database would end with status 0 and the container would start anyway
try {
    $db = $app->make(Connection::class);
    if ($db->driver() === 'pgsql') {
        $lock = crc32('love-of-my-life/vercel-bootstrap');
        $deadline = time() + LOCK_WAIT_SECONDS;
        while ((int) $db->selectOne('SELECT pg_try_advisory_lock(?)::int AS got', [$lock], true)['got'] !== 1) {
            if (time() >= $deadline) {
                fwrite(STDERR, 'bootstrap: another container has held the lock for ' . LOCK_WAIT_SECONDS . " s: starting without running them.\n");
                exit(0);
            }
            usleep(500_000);
        }
    }
} catch (\Throwable $e) {
    fwrite(STDERR, 'bootstrap: the database cannot be used: ' . $e->getMessage() . "\nbootstrap: not starting.\n");
    exit(1);
}

$run = static function (string $command): int {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . $command, $status);
    return $status;
};

$failed = false;
if (strtolower((string) (getenv('RUN_MIGRATIONS') ?: 'true')) === 'true') {
    echo "bootstrap: running database migrations\n";
    if ($run('naluz migrate') !== 0) {
        fwrite(STDERR, "bootstrap: the migrations failed: not starting.\n");
        $failed = true;
    }
}
if (!$failed) {
    foreach (['ADMIN' => 'bin/ensure-admin.php', 'QA' => 'bin/ensure-qa.php'] as $prefix => $script) {
        if ((string) getenv($prefix . '_EMAIL') !== '' && (string) getenv($prefix . '_PASSWORD') !== '' && $run($script) !== 0) {
            fwrite(STDERR, "bootstrap: WARNING: {$script} did not create the account (see above).\n");
        }
    }
}
if ($lock !== null) {
    $db->selectOne('SELECT pg_advisory_unlock(?)::int AS released', [$lock], true);
}
exit($failed ? 1 : 0);
