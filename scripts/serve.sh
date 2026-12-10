#!/bin/bash
# Pornește baza de date a proiectului (dacă nu merge deja) și site-ul, pe http://127.0.0.1:8000.
# PHP-ul portabil stă în .local/php; fără el se folosește cel din sistem.
cd "$(dirname "$0")/.." || exit 1

PHP=".local/php/php"
[ -x "$PHP" ] || PHP="php"

MYSQL="/opt/homebrew/opt/mysql@8.4/bin"
DATA="$HOME/Library/Application Support/booster-mysql"

if [ -d "$DATA/data" ] && ! "$MYSQL/mysqladmin" --no-defaults -h127.0.0.1 -P3399 -ubooster -pbooster ping >/dev/null 2>&1; then
    "$MYSQL/mysqld" --no-defaults --datadir="$DATA/data" --port=3399 --bind-address=127.0.0.1 \
        --socket=/tmp/booster-mysql.sock --mysqlx=OFF --pid-file="$DATA/mysql.pid" >"$DATA/mysql.log" 2>&1 &
    sleep 3
fi

export PHP_CLI_SERVER_WORKERS=6
exec "$PHP" -d memory_limit=512M artisan serve --host=127.0.0.1 --port=8000 --no-reload
