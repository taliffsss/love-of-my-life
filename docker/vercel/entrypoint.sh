#!/bin/sh
# Start-up for the Vercel image (Dockerfile.vercel). Like deploy/entrypoint.sh it runs the pending migrations and creates the administrator and
# the QA account when their variables are set, but through bin/vercel-bootstrap.php: containers start many times a day and several at once,
# so a database lock lets only one do it at a time.
set -e

echo "Starting Love of My Life (NaluzPHP) on Vercel..."

if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set. Add it to the Vercel project's environment variables (the same value as the server: payment data is sealed with it)." >&2
    exit 1
fi

cd /var/www/html
mkdir -p storage/app storage/cache storage/logs storage/sessions storage/nosql

# Migrations, then the administrator and the QA account. A failed migration stops the start (set -e).
php bin/vercel-bootstrap.php

# after the bootstrap: anything it wrote under storage/ must be writable by php-fpm
chown -R www-data:www-data storage
chmod -R 775 storage

# Compiled views are never re-checked in production: start from a clean cache.
rm -f storage/cache/views/* 2>/dev/null || true

exec supervisord -c /etc/supervisord.conf
