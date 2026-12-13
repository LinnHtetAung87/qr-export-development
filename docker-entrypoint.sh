#!/bin/sh
set -e
cd /var/www/html

# Create .env on first boot (Render service has no env vars configured)
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Production defaults for this Render deployment.
# Real environment variables set in Render still take precedence over .env.
sed -i 's|^APP_NAME=.*|APP_NAME="QR Exporting"|' .env
sed -i 's|^APP_ENV=.*|APP_ENV=production|' .env
sed -i 's|^APP_DEBUG=.*|APP_DEBUG=false|' .env
sed -i 's|^APP_URL=.*|APP_URL=https://qr-export-development.onrender.com|' .env
sed -i 's|^LOG_CHANNEL=.*|LOG_CHANNEL=stderr|' .env
if [ -n "$DATABASE_URL" ]; then
    # Persistent Postgres (Neon) via Render env var
    sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|' .env
    sed -i 's|^DB_PORT=.*|DB_PORT=5432|' .env
else
    sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|' .env
    sed -i 's|^DB_DATABASE=.*|DB_DATABASE=/var/www/html/database/database.sqlite|' .env
fi

# APP_KEY: prefer the persistent Render env var so sessions survive redeploys
if [ -n "$APP_KEY" ]; then
    if grep -q '^APP_KEY=' .env; then
        sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    else
        echo "APP_KEY=$APP_KEY" >> .env
    fi
elif ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

if [ -z "$DATABASE_URL" ]; then
    touch database/database.sqlite
fi
php artisan migrate --force || true
# Seed roles/permissions/test users only on an empty database
USER_COUNT=$(php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null || echo 0)
if [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force || true
fi
php artisan storage:link || true

# Laravel runtime directories (missing in the image -> session/Blade 500s)
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache storage/fonts storage/app/mpdf

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
