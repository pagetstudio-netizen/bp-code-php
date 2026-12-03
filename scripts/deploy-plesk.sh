#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP="$ROOT/laravel-app"
PHP_BIN="${PHP_BIN:-php}"

if [[ ! -f "$APP/.env" ]]; then
  echo "First deployment: create laravel-app/.env privately on Plesk; see docs/DEPLOIEMENT-PLESK.md." >&2
  exit 1
fi
command -v "$PHP_BIN" >/dev/null || { echo "PHP_BIN must point to the Plesk PHP CLI binary." >&2; exit 1; }
PHP_BIN="$(command -v "$PHP_BIN")"
export PHP_BIN
export PATH="$(dirname "$PHP_BIN"):$PATH"
"$PHP_BIN" -r 'if (PHP_VERSION_ID < 80200) { fwrite(STDERR, "PHP 8.2+ required.\n"); exit(1); }'

if [[ -z "${COMPOSER_BIN:-}" ]]; then
  if [[ -f /usr/lib/plesk-9.0/composer.phar ]]; then
    COMPOSER_BIN=/usr/lib/plesk-9.0/composer.phar
  elif command -v composer >/dev/null; then
    COMPOSER_BIN="$(command -v composer)"
  else
    echo "Set COMPOSER_BIN to the installed Composer 2 PHP script/phar." >&2
    exit 1
  fi
fi
command -v flock >/dev/null || { echo "The Linux flock utility is required to prevent parallel deployments." >&2; exit 1; }

mkdir -p "$APP/bootstrap/cache" "$APP/storage/logs" \
  "$APP/storage/framework/cache/data" "$APP/storage/framework/sessions" \
  "$APP/storage/framework/views" "$APP/storage/app/public"
exec 9>"$APP/storage/deploy-plesk.lock"
flock -n 9 || { echo "Another deployment is already running." >&2; exit 1; }
if [[ -f "$APP/storage/framework/down" ]]; then
  echo "The application is already in maintenance. Resolve that maintenance before deploying." >&2
  exit 1
fi
# PHP-FPM must run as this same Plesk subscription user; never use chmod 777.
chmod -R u+rwX "$APP/storage" "$APP/bootstrap/cache"

"$PHP_BIN" "$COMPOSER_BIN" install --working-dir="$APP" \
  --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

# With --no-scripts Composer does not clear old provider manifests. Remove only
# generated bootstrap caches before booting PHP without development packages.
rm -f "$APP/bootstrap/cache/"{config,events,packages,services,routes-v7}.php
cd "$APP"
"$PHP_BIN" artisan config:clear --no-interaction
"$PHP_BIN" artisan package:discover --no-interaction
"$PHP_BIN" "$APP/deploy/check-plesk.php"
bash "$ROOT/scripts/build-plesk.sh" --install

MAINTENANCE=0
cleanup() {
  status=$?
  trap - EXIT
  if [[ "$MAINTENANCE" == 1 ]]; then
    # Clear partially generated configuration/routes on failure before reopening.
    if [[ "$status" != 0 ]]; then
      "$PHP_BIN" artisan config:clear --no-interaction || true
      "$PHP_BIN" artisan route:clear --no-interaction || true
      "$PHP_BIN" artisan view:clear --no-interaction || true
    fi
    "$PHP_BIN" artisan up --no-interaction || status=1
  fi
  exit "$status"
}
trap cleanup EXIT
"$PHP_BIN" artisan down --retry=60 --no-interaction
MAINTENANCE=1

if [[ "${RUN_MIGRATIONS:-0}" == 1 ]]; then
  # Explicit opt-in only, after a production database backup.
  # On a migration failure leave maintenance enabled for manual recovery.
  MAINTENANCE=0
  "$PHP_BIN" artisan migrate --force --no-interaction
  MAINTENANCE=1
fi

# A connected but empty/wrong database must not be declared successfully deployed.
MAINTENANCE=0
"$PHP_BIN" "$APP/deploy/check-plesk.php" --schema
MAINTENANCE=1

"$PHP_BIN" artisan storage:link --no-interaction
"$PHP_BIN" artisan config:cache --no-interaction
"$PHP_BIN" artisan route:cache --no-interaction
"$PHP_BIN" artisan view:cache --no-interaction
"$PHP_BIN" artisan queue:restart --no-interaction
"$PHP_BIN" artisan up --no-interaction
MAINTENANCE=0
echo "Deployment finished. No accounts, products or transactions were deleted."
echo "Use the Plesk domain PHP-FPM restart/reload if OPcache timestamp validation is disabled."
