#!/usr/bin/env bash
# Deploy manual di SERVER: ambil kode terbaru dari GitHub lalu perbarui aplikasi.
# Jalankan dari folder aplikasi: bash deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

BRANCH="${BRANCH:-master}"

php artisan down --retry=60 || true
trap 'php artisan up' EXIT

git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"   # kode di server selalu sama persis dengan GitHub

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --no-audit --no-fund
npm run build

php artisan migrate --force

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chmod -R ug+rwX storage bootstrap/cache
php artisan storage:link || true
php artisan queue:restart || true

echo "Deploy selesai: $(git log -1 --format='%h %s')"
