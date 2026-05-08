#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
BACKUP_ROOT="${BACKUP_ROOT:-backups}"
TIMESTAMP="${BACKUP_TIMESTAMP:-$(date +%Y%m%d-%H%M%S)}"
BACKUP_NAME="openhausakte-${TIMESTAMP}"
BACKUP_DIR="${PROJECT_ROOT}/${BACKUP_ROOT}/${BACKUP_NAME}"
ARCHIVE_PATH="${PROJECT_ROOT}/${BACKUP_ROOT}/${BACKUP_NAME}.tar.gz"

cd "${PROJECT_ROOT}"

mkdir -p "${BACKUP_DIR}/config"

echo "Creating backup ${BACKUP_NAME}..."

GIT_REVISION="$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
APP_VERSION="$(tr -d '\n' < VERSION 2>/dev/null || echo unknown)"

docker compose exec -T db sh -c '
set -e
MYSQL_PWD="${MARIADB_PASSWORD}" mariadb-dump \
  --single-transaction \
  --routines \
  --triggers \
  --add-drop-table \
  -u "${MARIADB_USER}" \
  "${MARIADB_DATABASE}"
' > "${BACKUP_DIR}/database.sql"

if [ ! -s "${BACKUP_DIR}/database.sql" ]; then
  echo "Database dump was not created or is empty." >&2
  exit 1
fi

docker compose exec -T app tar -C /var/www/html -czf - app/storage > "${BACKUP_DIR}/storage.tar.gz"
tar -tzf "${BACKUP_DIR}/storage.tar.gz" >/dev/null

for file in .env.example docker-compose.yml VERSION composer.json composer.lock; do
  if [ -f "${file}" ]; then
    cp "${file}" "${BACKUP_DIR}/config/"
  fi
done

if [ -d docker ]; then
  cp -R docker "${BACKUP_DIR}/config/docker"
fi

cat > "${BACKUP_DIR}/manifest.txt" <<MANIFEST
OpenHausakte Backup
created_at=${TIMESTAMP}
git_revision=${GIT_REVISION}
app_version=${APP_VERSION}

Included:
- database.sql
- storage.tar.gz
- selected non-sensitive config files in config/

Not included:
- .env
- Docker volumes outside the exported database/storage data

Restore:
- Test first with: bash scripts/restore.sh --dry-run ${BACKUP_ROOT}/${BACKUP_NAME}.tar.gz
- Restore with: bash scripts/restore.sh --yes ${BACKUP_ROOT}/${BACKUP_NAME}.tar.gz
MANIFEST

(cd "${PROJECT_ROOT}/${BACKUP_ROOT}" && tar -czf "${BACKUP_NAME}.tar.gz" "${BACKUP_NAME}")
tar -tzf "${ARCHIVE_PATH}" >/dev/null

echo "Backup directory: ${BACKUP_DIR}"
echo "Backup archive:   ${ARCHIVE_PATH}"
echo "Done."
