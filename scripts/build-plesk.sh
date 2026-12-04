#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ -n "${NODE_BIN_DIR:-}" ]]; then
  export PATH="$NODE_BIN_DIR:$PATH"
fi

command -v node >/dev/null || { echo "Node.js 22.12+ is required for the Vite build." >&2; exit 1; }
node -e 'const [major, minor] = process.versions.node.split(".").map(Number); if (!(major > 22 || (major === 22 && minor >= 12) || (major === 20 && minor >= 19))) { console.error("Node.js 22.12+ recommended (20.19+ also supported)."); process.exit(1); }'

if [[ -n "${PNPM_BIN:-}" ]]; then
  command -v "$PNPM_BIN" >/dev/null
  PNPM=("$PNPM_BIN")
elif command -v pnpm >/dev/null; then
  PNPM=(pnpm)
elif command -v corepack >/dev/null; then
  PNPM=(corepack pnpm)
else
  echo "Install pnpm 10.26.1 (or Corepack) for this server account first." >&2
  exit 1
fi
[[ "$("${PNPM[@]}" --version)" == "10.26.1" ]] || { echo "Install the locked pnpm version 10.26.1." >&2; exit 1; }

case "${1:-}" in
  --install)
    # The catalog: versions are resolved by the existing workspace lockfile.
    # Include devDependencies because Vite and Tailwind are build tools.
    NODE_ENV=development "${PNPM[@]}" --filter @workspace/mining-laravel... install --frozen-lockfile --prod=false
    ;;
  "") ;;
  *) echo "Usage: bash scripts/build-plesk.sh [--install]" >&2; exit 1 ;;
esac

NODE_ENV=production "${PNPM[@]}" --filter @workspace/mining-laravel run build
rm -f "$ROOT/laravel-app/public/hot"
"${PHP_BIN:-php}" "$ROOT/laravel-app/deploy/verify-build.php"
