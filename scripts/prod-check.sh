#!/usr/bin/env bash
set -euo pipefail

echo "=== Zeus Donuts Production Pre-Flight Check ==="

fail=0

check_env() {
    local key="$1"
    local expected="$2"
    local val
    val=$(grep -E "^${key}=" .env 2>/dev/null | head -n1 | cut -d= -f2- | tr -d '"' || true)
    if [[ "$val" != "$expected" ]]; then
        echo "[FAIL] .env ${key}=${val:-<unset>} (expected ${expected})"
        fail=1
    else
        echo "[OK]   .env ${key}=${val}"
    fi
}

if [[ ! -f .env ]]; then
    echo "[FAIL] .env file missing"
    exit 1
fi

check_env "APP_ENV" "production"
check_env "APP_DEBUG" "false"
check_env "SESSION_SECURE_COOKIE" "true"

if [[ -L public/storage ]]; then
    echo "[OK]   public/storage symlink exists"
else
    echo "[FAIL] public/storage symlink missing (run: php artisan storage:link)"
    fail=1
fi

if [[ -f public/build/manifest.json ]]; then
    echo "[OK]   Vite production build manifest present"
else
    echo "[FAIL] public/build/manifest.json missing (run: npm run build)"
    fail=1
fi

if [[ -f bootstrap/cache/config.php && -f bootstrap/cache/routes-v7.php ]]; then
    echo "[OK]   Config and route caches present"
else
    echo "[WARN] Config or route cache missing (run: php artisan config:cache && php artisan route:cache && php artisan view:cache)"
fi

if [[ ! -w storage || ! -w bootstrap/cache ]]; then
    echo "[FAIL] storage/ or bootstrap/cache/ is not writable"
    fail=1
else
    echo "[OK]   storage/ and bootstrap/cache/ are writable"
fi

if [[ "$fail" -ne 0 ]]; then
    echo "Pre-flight check failed."
    exit 1
fi

echo "All production pre-flight checks passed."
