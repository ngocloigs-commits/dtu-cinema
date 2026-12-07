#!/bin/sh
set -eu

attempt=1
until php artisan db:show --no-interaction >/dev/null 2>&1; do
    if [ "$attempt" -ge 25 ]; then
        echo "The database is unavailable or its settings are invalid." >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 3
done

exec php artisan migrate --force --no-interaction
