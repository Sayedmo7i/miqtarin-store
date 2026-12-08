#!/usr/bin/env bash
set -euo pipefail

# MUQTARIN Store — Idempotent Production Deployment Script
# Executed manually on the VPS or automatically by GitHub Actions CD (.github/workflows/cd-deploy.yml).

DEPLOY_PATH="${DEPLOY_PATH:-/www/wwwroot/store.muqtaren.com}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
if [ -z "${PHP_BIN:-}" ]; then
    if [ -x "/www/server/php/82/bin/php" ]; then
        PHP_BIN="/www/server/php/82/bin/php"
    elif command -v php8.2 >/dev/null 2>&1; then
        PHP_BIN="$(command -v php8.2)"
    else
        PHP_BIN="$(command -v php)"
    fi
fi
COMPOSER_BIN="${COMPOSER_BIN:-$(command -v composer || echo /usr/local/bin/composer)}"
WEB_USER="${WEB_USER:-www}"

echo "==> [MUQTARIN CD] Deploying branch '${DEPLOY_BRANCH}' in ${DEPLOY_PATH}"

cd "${DEPLOY_PATH}"

if [ ! -d ".git" ]; then
    echo "ERROR: ${DEPLOY_PATH} is not a git repository." >&2
    exit 1
fi

git fetch --prune origin "${DEPLOY_BRANCH}"
git checkout -f "${DEPLOY_BRANCH}"
git reset --hard "origin/${DEPLOY_BRANCH}"

cd "${DEPLOY_PATH}/backend"

if [ ! -f ".env" ]; then
    echo "ERROR: backend/.env is missing. Provision production .env before deploying." >&2
    exit 1
fi

echo "==> Installing production PHP dependencies..."
export COMPOSER_ALLOW_SUPERUSER=1
"${PHP_BIN}" "${COMPOSER_BIN}" install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo "==> Running Laravel migrations..."
"${PHP_BIN}" artisan migrate --force

echo "==> Ensuring foundation data and 94 category visuals..."
"${PHP_BIN}" artisan muqtarin:first-deploy

echo "==> Ensuring storage symlink and rebuilding caches..."
if [ ! -L "public/storage" ]; then
    "${PHP_BIN}" artisan storage:link || true
fi
"${PHP_BIN}" artisan optimize:clear
"${PHP_BIN}" artisan config:cache
"${PHP_BIN}" artisan route:cache || echo "==> Skipping route:cache (legacy route definitions contain duplicate names)"
"${PHP_BIN}" artisan view:cache

if id "${WEB_USER}" >/dev/null 2>&1; then
    echo "==> Updating writable directory ownership for ${WEB_USER}..."
    chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache public/assets/categories
fi
chmod -R ug+rwX storage bootstrap/cache

echo "==> Reloading PHP-FPM if available..."
if systemctl is-active --quiet php-fpm-82 2>/dev/null; then
    systemctl reload php-fpm-82 || true
elif systemctl is-active --quiet php8.2-fpm 2>/dev/null; then
    systemctl reload php8.2-fpm || true
elif [ -x "/etc/init.d/php-fpm-82" ]; then
    /etc/init.d/php-fpm-82 reload || true
fi

echo "==> [MUQTARIN CD] Deployment finished successfully at $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
