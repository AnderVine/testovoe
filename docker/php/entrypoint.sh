#!/bin/sh
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

until php artisan db:show > /dev/null 2>&1; do
    echo "Ждём базу данных..."
    sleep 2
done

if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

mkdir -p storage/app/reports/tmp storage/phpstan
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
