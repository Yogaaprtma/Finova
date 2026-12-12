#!/usr/bin/env sh
set -eu

cd /app

# Ensure Laravel writable directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R ug+rwX storage bootstrap/cache

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Clear stale caches and rebuild production caches from live environment variables
php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Run database migrations automatically unless explicitly disabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

echo "Starting Finova FrankenPHP server on port ${PORT:-8080}..."
exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
