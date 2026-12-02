#!/bin/sh
# Start-up for the Vercel image (Dockerfile.vercel). Unlike deploy/entrypoint.sh it touches no database: the container may start many times
# a day and several copies may start together, so migrations are run by hand (php naluz migrate) and the administrator already exists.
set -e

echo "Starting Love of My Life (NaluzPHP) on Vercel..."

if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set. Add it to the Vercel project's environment variables (the same value as the server: payment data is sealed with it)." >&2
    exit 1
fi

cd /var/www/html
mkdir -p storage/app storage/cache storage/logs storage/sessions storage/nosql
chown -R www-data:www-data storage
chmod -R 775 storage

# Compiled views are never re-checked in production: start from a clean cache.
rm -f storage/cache/views/* 2>/dev/null || true

exec supervisord -c /etc/supervisord.conf
