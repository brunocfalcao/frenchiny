#!/bin/bash
# Deploy Frenchiny Laravel backend to production VPS.
# Configure FRENCHINY_DEPLOY_HOST and FRENCHINY_DEPLOY_PATH via environment or defaults.
set -euo pipefail

DEPLOY_HOST="${FRENCHINY_DEPLOY_HOST:-development-server}"
DEPLOY_PATH="${FRENCHINY_DEPLOY_PATH:-/home/development/api.frenchiny.com}"

cd "$(dirname "$0")"

rsync -az --delete \
  --exclude '.git' \
  --exclude 'vendor' \
  --exclude 'node_modules' \
  --exclude 'mobile' \
  --exclude '.env' \
  --exclude '.deployed-tag' \
  --exclude 'db-backups' \
  --exclude 'storage/logs/*.log' \
  --exclude 'storage/app/private/*' \
  --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/sessions/*' \
  --exclude 'storage/framework/views/*' \
  --exclude 'database/database.sqlite' \
  ./ "${DEPLOY_HOST}:${DEPLOY_PATH}/"

ssh "${DEPLOY_HOST}" "DEPLOY_PATH='${DEPLOY_PATH}' bash -s" <<'REMOTE'
set -euo pipefail
cd "$DEPLOY_PATH"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize
sudo supervisorctl restart 'frenchiny-worker:*'
REMOTE

echo "Deployed ${DEPLOY_PATH}."
