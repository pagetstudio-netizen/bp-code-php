#!/usr/bin/env bash
set -euo pipefail

APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

mkdir -p \
  "$APP_ROOT/bootstrap/cache" \
  "$APP_ROOT/storage/framework/cache/data" \
  "$APP_ROOT/storage/framework/sessions" \
  "$APP_ROOT/storage/framework/testing" \
  "$APP_ROOT/storage/framework/views"

cd "$APP_ROOT"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG=false
export SESSION_SECURE_COOKIE=true
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"

exec php -d register_argc_argv=0 -S "0.0.0.0:${PORT:-8000}" -t public public/replit-router.php
