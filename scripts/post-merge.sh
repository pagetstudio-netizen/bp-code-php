#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# This hook has no terminal. Keep build tooling even when NODE_ENV=production.
CI=true pnpm install --frozen-lockfile --prod=false

mkdir -p laravel-app/bootstrap/cache laravel-app/storage/logs \
  laravel-app/storage/framework/cache/data \
  laravel-app/storage/framework/sessions \
  laravel-app/storage/framework/testing \
  laravel-app/storage/framework/views

composer install --working-dir=laravel-app --no-interaction --prefer-dist \
  --no-scripts --optimize-autoloader

# Old package manifests may refer to dependencies removed by the merge.
rm -f laravel-app/bootstrap/cache/{packages,services}.php
(
  cd laravel-app
  php artisan config:clear --no-interaction
  php artisan route:clear --no-interaction
  php artisan view:clear --no-interaction
  php artisan package:discover --no-interaction
)

pnpm --filter @workspace/mining-laravel run build

# The Laravel app uses the existing Supabase database. Never push the unrelated
# Drizzle schema or replay data migrations/seeds during dependency reconciliation.
echo "Post-merge setup completed without database migrations, schema pushes or seeds."
