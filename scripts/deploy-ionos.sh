#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

REMOTE_HOST="${OPENHAUSAKTE_DEPLOY_HOST:-ionos-vps}"
REMOTE_ROOT="${OPENHAUSAKTE_DEPLOY_ROOT:-/srv/docker/sites/openhausakte}"
REMOTE_APP="${OPENHAUSAKTE_DEPLOY_APP:-${REMOTE_ROOT}/app}"
REMOTE_BACKUP_ROOT="${OPENHAUSAKTE_DEPLOY_BACKUP_ROOT:-/srv/docker/sites/openhausakte-backups}"
COMPOSE_FILE="${OPENHAUSAKTE_DEPLOY_COMPOSE:-compose.yml}"
BUILD_ID="${OPENHAUSAKTE_DEPLOY_BUILD:-$(git -C "${PROJECT_ROOT}" rev-parse --short HEAD)}"

if [ -n "$(git -C "${PROJECT_ROOT}" status --porcelain)" ] && [ "${OPENHAUSAKTE_DEPLOY_ALLOW_DIRTY:-0}" != "1" ]; then
  echo "Working tree is not clean. Commit changes first or set OPENHAUSAKTE_DEPLOY_ALLOW_DIRTY=1." >&2
  exit 1
fi

echo "Deploying OpenHausakte ${BUILD_ID} to ${REMOTE_HOST}:${REMOTE_ROOT}"

ssh "${REMOTE_HOST}" "set -euo pipefail
cd '${REMOTE_ROOT}'
ts=\$(date +%Y%m%d-%H%M%S)
mkdir -p '${REMOTE_BACKUP_ROOT}'
if [ -f .env ]; then
  cp .env '${REMOTE_BACKUP_ROOT}/.env-before-deploy-'\${ts}
fi
if [ -f '${COMPOSE_FILE}' ]; then
  cp '${COMPOSE_FILE}' '${REMOTE_BACKUP_ROOT}/compose-before-deploy-'\${ts}'.yml'
fi
tar --exclude=app/app/storage --exclude=app/.git --exclude=app/vendor --exclude=app/node_modules --exclude=app/.phpunit.cache --exclude=app/test-results -czf '${REMOTE_BACKUP_ROOT}/app-before-deploy-'\${ts}'.tar.gz' app
echo \"remote-backup=\${ts}\"
"

rsync -az --delete --timeout=60 \
  --exclude='.git/' \
  --exclude='.DS_Store' \
  --exclude='.vscode/' \
  --exclude='.env' \
  --exclude='.env.local' \
  --exclude='.env.*.local' \
  --exclude='node_modules/' \
  --exclude='/vendor/' \
  --exclude='.phpunit.cache/' \
  --exclude='test-results/' \
  --exclude='backups/' \
  --exclude='app/storage/' \
  "${PROJECT_ROOT}/" "${REMOTE_HOST}:${REMOTE_APP}/"

ssh "${REMOTE_HOST}" "set -euo pipefail
cd '${REMOTE_ROOT}'
if grep -q '^APP_BUILD=' .env; then
  sed -i 's/^APP_BUILD=.*/APP_BUILD=${BUILD_ID}/' .env
else
  printf '\nAPP_BUILD=${BUILD_ID}\n' >> .env
fi

docker compose -f '${COMPOSE_FILE}' up -d --build
docker compose -f '${COMPOSE_FILE}' up -d --force-recreate web
docker compose -f '${COMPOSE_FILE}' exec -T app composer install --no-interaction --no-dev --optimize-autoloader
docker compose -f '${COMPOSE_FILE}' exec -T app php app/bin/migrate.php
docker compose -f '${COMPOSE_FILE}' exec -T app composer lint
docker compose -f '${COMPOSE_FILE}' exec -T app php app/bin/healthcheck.php
docker compose -f '${COMPOSE_FILE}' ps
"

APP_URL="$(ssh "${REMOTE_HOST}" "cd '${REMOTE_ROOT}' && awk -F= '\$1 == \"APP_URL\" { sub(/^[^=]*=/, \"\"); print; exit }' .env")"

if [ -n "${APP_URL}" ]; then
  bash "${PROJECT_ROOT}/scripts/smoke-pwa-shell.sh" "${APP_URL}"

  login_status="$(curl -sS -o /dev/null -w '%{http_code}' "${APP_URL%/}/login")"
  storage_status="$(curl -sS -I -o /dev/null -w '%{http_code}' "${APP_URL%/}/storage/overview")"
  blocked_storage_status="$(curl -sS -I -o /dev/null -w '%{http_code}' "${APP_URL%/}/storage/uploads/deploy-check.txt")"

  if [ "${login_status}" != "200" ]; then
    echo "Deployment smoke failed: /login expected 200, got ${login_status}" >&2
    exit 1
  fi

  if [ "${storage_status}" != "302" ]; then
    echo "Deployment smoke failed: /storage/overview without login expected 302, got ${storage_status}" >&2
    exit 1
  fi

  if [ "${blocked_storage_status}" != "403" ]; then
    echo "Deployment smoke failed: /storage/uploads/... expected 403, got ${blocked_storage_status}" >&2
    exit 1
  fi
fi

echo "Deployment finished: ${BUILD_ID}"
