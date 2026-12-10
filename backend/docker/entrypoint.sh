#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    unset APP_KEY

    if [ ! -f .env ]; then
        cp .env.example .env
    fi

    if ! grep -q '^APP_KEY=base64:' .env; then
        php artisan key:generate --force
    fi
fi

# As variáveis vêm do Docker; o arquivo vazio só evita aviso do "artisan test".
touch .env

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

php artisan migrate --force
php artisan db:seed --force

exec "$@"
