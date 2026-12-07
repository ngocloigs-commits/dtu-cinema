#!/bin/sh
set -eu

mkdir -p public/uploads
chown www-data:www-data public/uploads

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:10000}}"
export ASSET_URL="${ASSET_URL:-$APP_URL}"
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:${RENDER_APP_KEY:?Set APP_KEY or RENDER_APP_KEY}"
fi

if [ "${DB_CONNECTION:-}" = sqlite ]; then
    touch "$DB_DATABASE"
    chown www-data:www-data "$DB_DATABASE"
fi

sh deploy/render/migrate.sh
if [ "${RENDER_DEMO_CATALOG:-false}" = true ]; then
    php artisan cinema:init-demo --no-interaction
fi

php artisan config:cache
chown www-data:www-data bootstrap/cache/config.php
exec supervisord -n -c deploy/render/supervisord.conf
