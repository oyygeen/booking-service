#!/bin/sh

set -e

mkdir -p /application/storage/app/public
mkdir -p /application/storage/framework/cache/data
mkdir -p /application/storage/framework/sessions
mkdir -p /application/storage/framework/views
mkdir -p /application/storage/logs
mkdir -p /application/bootstrap/cache

if [ ! -f "/application/.env" ]; then
    cp /application/.env.example /application/.env
fi

if [ ! -f "/application/vendor/autoload.php" ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

if ! grep -q "APP_KEY=base64" /application/.env; then
    php artisan key:generate
fi

DB_USERNAME=${DB_USERNAME:-user}
DB_PASSWORD=${DB_PASSWORD:-password}

export PGPASSWORD="${DB_PASSWORD}"
until pg_isready -h pgsql -p 5432 -U "${DB_USERNAME}"; do
  sleep 2
done

php artisan migrate --force --seed

chown -R www-data:www-data /application/storage /application/bootstrap/cache
chmod -R 775 /application/storage /application/bootstrap/cache

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
