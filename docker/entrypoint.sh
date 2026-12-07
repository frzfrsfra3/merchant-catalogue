#!/bin/sh
set -e

cd /app

if [ ! -d vendor ]; then
  composer install --prefer-dist --no-interaction
fi

if [ ! -f vendor/bin/phpunit ]; then
  composer install --prefer-dist --no-interaction
fi

echo "Waiting for PostgreSQL..."
wait-for-it db:5432 -t 60

php bin/console doctrine:database:create --if-not-exists --no-interaction || true
php bin/console doctrine:migrations:migrate --no-interaction

if [ "${LOAD_FIXTURES:-0}" = "1" ]; then
  php bin/console doctrine:fixtures:load --no-interaction
fi

exec "$@"