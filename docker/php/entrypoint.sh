#!/bin/sh
set -e

cd /var/www

if [ "$CONTAINER_ROLE" = "app" ]; then
    if [ ! -f .env ]; then
        echo "ERROR: backend/.env belum ada. Salin backend/.env.example lalu sesuaikan."
        exit 1
    fi

    if [ -z "$APP_KEY" ]; then
        echo "Menunggu APP_KEY dari environment..."
    fi

    php artisan config:clear
    php artisan storage:link 2>/dev/null || true
    php artisan migrate --force

    if [ "$SEED_DATABASE" = "true" ]; then
        php artisan db:seed --force
    fi

    php artisan config:cache
    php artisan route:cache || true
    php artisan view:cache || true
fi

exec "$@"
