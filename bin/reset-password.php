#!/usr/bin/env php
<?php

/**
 * Sets a new password on an existing account (App\Services\AccountPassword). The password is read from the environment variable NEW_PASSWORD,
 * never from the command line: a command line shows up in the process list and in the shell history.
 *
 *   docker exec -e NEW_PASSWORD="$(cat ~/new-password.txt)" $(docker ps -q -f name=loveofmylife_web) php bin/reset-password.php admin@example.com
 *
 * Only the account's password changes (and a pending "forgot password" code is cleared). Sessions that are already signed in stay signed in.
 */

declare(strict_types=1);

use App\Services\AccountPassword;

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}
if (count($argv) !== 2) {
    fwrite(STDERR, "Usage: NEW_PASSWORD=... php bin/reset-password.php <account e-mail>\n");
    exit(2);
}

$app = require __DIR__ . '/../bootstrap/app.php';
$app->registerErrorHandler();
$app->boot();

try {
    $result = $app->make(AccountPassword::class)->set($argv[1], (string) (getenv('NEW_PASSWORD') ?: ''));
} catch (\InvalidArgumentException | \DomainException $e) {
    fwrite(STDERR, 'Password not changed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Password not changed: ' . $e::class . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo sprintf('Password changed for %s #%d.', $result['is_admin'] ? 'administrator' : 'account', $result['id']) . PHP_EOL;
if (!$result['active']) {
    echo 'Note: this account is not active, so it still cannot sign in (deactivated or suspended).' . PHP_EOL;
}
