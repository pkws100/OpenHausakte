#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
QUALITY_DB_NAME="openhausakte_quality_$(date +%Y%m%d%H%M%S)_$$"
QUALITY_DB_CREATED=0

cleanup_quality_db() {
  if [ "${QUALITY_DB_CREATED}" = "1" ]; then
    docker compose exec -T db sh -c "MYSQL_PWD=\"\$MARIADB_ROOT_PASSWORD\" mariadb -uroot -e \"DROP DATABASE IF EXISTS \\\`${QUALITY_DB_NAME}\\\`;\"" >/dev/null 2>&1 || true
  fi
}
trap cleanup_quality_db EXIT

cd "${PROJECT_ROOT}"

echo "== Docker build/start =="
docker compose up -d --build

echo "== Composer install =="
docker compose exec -T app composer install --no-interaction --no-progress

echo "== Migrations =="
docker compose exec -T app php app/bin/migrate.php
docker compose exec -T app php app/bin/migrate.php

echo "== Fresh migration smoke =="
docker compose exec -T db sh -c "MYSQL_PWD=\"\$MARIADB_ROOT_PASSWORD\" mariadb -uroot -e \"CREATE DATABASE \\\`${QUALITY_DB_NAME}\\\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON \\\`${QUALITY_DB_NAME}\\\`.* TO '\$MARIADB_USER'@'%'; FLUSH PRIVILEGES;\""
QUALITY_DB_CREATED=1
docker compose exec -T -e DB_DATABASE="${QUALITY_DB_NAME}" app php app/bin/migrate.php
docker compose exec -T -e DB_DATABASE="${QUALITY_DB_NAME}" app php app/bin/migrate.php

echo "== PHP lint =="
docker compose exec -T app composer lint

echo "== PHPUnit =="
docker compose exec -T app composer test

echo "== JavaScript syntax =="
node --check app/public/assets/js/app.js
node --check app/public/assets/js/statistics.js
node --check app/public/service-worker.js

echo "== Script syntax =="
bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh scripts/smoke-local.sh scripts/smoke-pwa-shell.sh scripts/deploy-ionos.sh

echo "== PWA shell smoke =="
bash scripts/smoke-pwa-shell.sh

echo "== HTTP/workflow smoke =="
bash scripts/smoke-local.sh

echo "== Git whitespace check =="
git diff --check

echo "OpenHausakte local quality gate passed."
