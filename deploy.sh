#!/usr/bin/env bash
# Rilis ke hosting Rumahweb. Jalankan lewat SSH di folder aplikasi: bash deploy.sh
set -e
php artisan down --retry=30 || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize || true
php artisan up
echo "Rilis selesai."
