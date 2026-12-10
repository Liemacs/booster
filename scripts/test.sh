#!/bin/bash
# Rulează testele. Cu SQLite în memorie, dacă PHP are extensia pdo_sqlite; altfel pe baza MySQL booster_test.
cd "$(dirname "$0")/.." || exit 1

PHP=".local/php/php"
[ -x "$PHP" ] || PHP="php"

if ! "$PHP" -m | grep -qi '^pdo_sqlite$'; then
    export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT="${DB_PORT:-3399}" DB_DATABASE=booster_test DB_USERNAME=booster DB_PASSWORD=booster
fi

"$PHP" artisan config:clear >/dev/null
exec "$PHP" -d memory_limit=1G vendor/bin/phpunit "$@"
