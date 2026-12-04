#!/usr/bin/env bash
# Run as the Plesk subscription user, never as root.
set -Eeuo pipefail
umask 0022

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
"$PHP_BIN" -r '
if (PHP_VERSION_ID < 80200) { fwrite(STDERR, "PHP 8.2+ required.\n"); exit(1); }
foreach (["ctype", "curl", "dom", "fileinfo", "gd", "mbstring", "openssl", "pdo", "pdo_pgsql", "session", "tokenizer", "xml"] as $ext) {
    if (!extension_loaded($ext)) { fwrite(STDERR, "Missing PHP extension: ".$ext."\n"); exit(1); }
}'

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
chmod 600 "$APP/.env"
chmod -R u+rwX "$APP/storage" "$APP/bootstrap/cache"

# Fail a frontend build before replacing the PHP dependencies.
bash "$ROOT/scripts/build-plesk.sh" --install
"$PHP_BIN" "$COMPOSER_BIN" install --working-dir="$APP" \
  --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader
"$PHP_BIN" "$COMPOSER_BIN" check-platform-reqs --working-dir="$APP" --no-dev

# Remove only generated bootstrap caches, not sessions, uploads or records.
rm -f "$APP/bootstrap/cache/"{config,events,packages,services,routes-v7}.php
cd "$APP"
"$PHP_BIN" artisan config:clear --no-interaction
"$PHP_BIN" artisan package:discover --no-interaction
"$PHP_BIN" "$APP/deploy/check-plesk.php"

MAINTENANCE=0
cleanup() {
  status=$?
  trap - EXIT
  if [[ "$MAINTENANCE" == 1 ]]; then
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
  MAINTENANCE=0
  "$PHP_BIN" artisan migrate --force --no-interaction
  MAINTENANCE=1
fi

# Never reopen on an empty/wrong database. This check is read-only.
MAINTENANCE=0
"$PHP_BIN" "$APP/deploy/check-plesk.php" --schema
MAINTENANCE=1

if [[ ! -e public/storage && ! -L public/storage ]]; then
  "$PHP_BIN" artisan storage:link --no-interaction
else
  "$PHP_BIN" -r 'if (!is_link("public/storage") || realpath("public/storage") !== realpath("storage/app/public")) { fwrite(STDERR, "public/storage exists but does not point to storage/app/public. Check it without deleting uploads.\n"); exit(1); }'
fi
"$PHP_BIN" artisan config:cache --no-interaction
"$PHP_BIN" artisan route:cache --no-interaction
"$PHP_BIN" artisan view:cache --no-interaction
find bootstrap/cache -maxdepth 1 -type f -name '*.php' -exec chmod 600 {} +
"$PHP_BIN" artisan queue:restart --no-interaction
"$PHP_BIN" artisan up --no-interaction
MAINTENANCE=0
echo "Déploiement terminé. Aucun compte, produit ou historique supprimé."
echo "Use the Plesk domain PHP-FPM restart/reload if OPcache timestamp validation is disabled."
