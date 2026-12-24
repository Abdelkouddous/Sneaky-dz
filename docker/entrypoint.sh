#!/bin/sh
# Prepares the database, then starts the web server.
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Create one with: echo \"base64:\$(openssl rand -base64 32)\"" >&2
    exit 1
fi
# Render generates a plain base64 value; Laravel expects the prefix.
case "$APP_KEY" in
    base64:*) ;;
    *) export APP_KEY="base64:$APP_KEY" ;;
esac

# The database can take a few seconds to accept connections on a first start.
tries=0
until php artisan migrate --force --seed; do
    tries=$((tries + 1))
    if [ "$tries" -ge 10 ]; then
        echo "The database is still not ready after $tries attempts." >&2
        exit 1
    fi
    sleep 3
done

exec docker-php-entrypoint "$@"
