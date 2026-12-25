#!/usr/bin/env bash
set -euo pipefail

DOMAIN_DIR="/home/u986744484/domains/absid.org"
APP_DIR="${DOMAIN_DIR}/app"
PUBLIC_HTML="${DOMAIN_DIR}/public_html"
PHP_BIN="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
BRANCH="${1:-main}"

if [ ! -x "$PHP_BIN" ]; then
    PHP_BIN="$(command -v php)"
fi

cd "$APP_DIR"

echo "==> [1/7] Enabling maintenance mode..."
"$PHP_BIN" artisan down --retry=60 --no-interaction || true
trap '"$PHP_BIN" artisan up --no-interaction || true' EXIT

echo "==> [2/7] Pulling latest code from origin/${BRANCH}..."
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> [3/7] Installing production Composer dependencies (Hostinger-safe --no-scripts)..."
composer install --no-dev --optimize-autoloader --no-scripts --no-interaction --prefer-dist
"$PHP_BIN" artisan package:discover --no-interaction

echo "==> [4/7] Running database migrations..."
"$PHP_BIN" artisan migrate --force --no-interaction

echo "==> [5/7] Syncing public_html assets and secure entry bridge..."
rm -rf "${PUBLIC_HTML}/build"
cp -r "${APP_DIR}/public/build" "${PUBLIC_HTML}/build"
if [ -d "${APP_DIR}/public/images" ]; then
    rm -rf "${PUBLIC_HTML}/images"
    cp -r "${APP_DIR}/public/images" "${PUBLIC_HTML}/images"
fi
cp "${APP_DIR}/deploy/hostinger/index.php" "${PUBLIC_HTML}/index.php"
cp "${APP_DIR}/public/.htaccess" "${PUBLIC_HTML}/.htaccess"
cp "${APP_DIR}/public/robots.txt" "${PUBLIC_HTML}/robots.txt"
[ -f "${APP_DIR}/public/favicon.ico" ] && cp "${APP_DIR}/public/favicon.ico" "${PUBLIC_HTML}/favicon.ico" || true
[ -f "${APP_DIR}/public/favicon-32x32.png" ] && cp "${APP_DIR}/public/favicon-32x32.png" "${PUBLIC_HTML}/favicon-32x32.png" || true
[ -f "${APP_DIR}/public/apple-touch-icon.png" ] && cp "${APP_DIR}/public/apple-touch-icon.png" "${PUBLIC_HTML}/apple-touch-icon.png" || true
ln -sfn "${APP_DIR}/storage/app/public" "${PUBLIC_HTML}/storage"
chmod -R ug+rwx "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

echo "==> [6/7] Rebuilding Laravel production caches..."
"$PHP_BIN" artisan optimize:clear --no-interaction
"$PHP_BIN" artisan config:cache --no-interaction
"$PHP_BIN" artisan route:cache --no-interaction
"$PHP_BIN" artisan view:cache --no-interaction

echo "==> [7/7] Disabling maintenance mode & running smoke check..."
"$PHP_BIN" artisan up --no-interaction
trap - EXIT

HTTP_CODE="$(curl -s -o /dev/null -w '%{http_code}' -L https://absid.org/)"
echo "==> Live smoke check: https://absid.org/ -> HTTP ${HTTP_CODE}"
if [ "$HTTP_CODE" -ne 200 ]; then
    echo "WARNING: Expected HTTP 200 but received HTTP ${HTTP_CODE}. Check storage/logs/laravel.log"
    exit 1
fi

echo "==> Deployment complete ($(git rev-parse --short HEAD))."
