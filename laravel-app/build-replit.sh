#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

composer install \
  --working-dir="$ROOT/laravel-app" \
  --no-dev \
  --no-interaction \
  --prefer-dist \
  --no-scripts \
  --optimize-autoloader

pnpm --filter @workspace/mining-laravel run build

mkdir -p \
  "$ROOT/laravel-app/bootstrap/cache" \
  "$ROOT/laravel-app/storage/framework/cache/data" \
  "$ROOT/laravel-app/storage/framework/sessions" \
  "$ROOT/laravel-app/storage/framework/testing" \
  "$ROOT/laravel-app/storage/framework/views"

cd "$ROOT/laravel-app"
php artisan package:discover --ansi
