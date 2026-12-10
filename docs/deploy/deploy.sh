#!/usr/bin/env bash
# Booster.md — actualizarea serverului cu ultima versiune de pe ramura main.
# Rulat din dosarul proiectului de pe server (de exemplu /var/www/booster), ca utilizatorul serverului web.
#
# CSS / JS se compilează pe calculatorul de lucru (npm run build) și public/build se urcă separat
# (nu este în git); dacă serverul are Node, se poate decomenta `npm ci && npm run build`.

set -euo pipefail

php artisan down --retry=30 --refresh=15

git pull --ff-only origin main

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
# npm ci && npm run build

php artisan migrate --force

# Cache-urile de producție (se refac la fiecare actualizare).
php artisan optimize          # config, rute, evenimente, vizualizări
php artisan storage:link 2>/dev/null || true

# Worker-ul cozii pornește din nou cu codul nou.
php artisan queue:restart

php artisan up
