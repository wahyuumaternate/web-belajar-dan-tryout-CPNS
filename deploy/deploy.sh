#!/usr/bin/env bash
# Dijalankan DI SERVER setelah kode diupload (oleh GitHub Actions atau rsync manual).
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --retry=60 || true
trap 'php artisan up' EXIT

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan migrate --force

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chmod -R ug+rwX storage bootstrap/cache
php artisan storage:link || true

# Pekerja antrean memuat ulang kode baru (aman bila belum ada worker).
php artisan queue:restart || true
