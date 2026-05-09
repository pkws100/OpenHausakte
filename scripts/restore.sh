#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
DRY_RUN=0
YES=0
BACKUP_INPUT=""
TMP_DIR=""

usage() {
  cat <<'USAGE'
Usage:
  bash scripts/restore.sh --dry-run backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
  bash scripts/restore.sh --yes backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
  bash scripts/restore.sh --yes backups/openhausakte-YYYYmmdd-HHMMSS/

Options:
  --dry-run  Validate the backup without restoring data.
  --yes      Confirm destructive restore of database and storage.
USAGE
}

cleanup() {
  if [ -n "${TMP_DIR}" ] && [ -d "${TMP_DIR}" ]; then
    rm -rf "${TMP_DIR}"
  fi
}
trap cleanup EXIT

validate_storage_archive() {
  local archive="$1"
  local invalid_path
  local invalid_type

  tar -tzf "${archive}" >/dev/null

  invalid_path="$(
    tar -tzf "${archive}" | awk '
      $0 == "" { next }
      $0 ~ /^\// { print; exit }
      $0 ~ /(^|\/)\.\.($|\/)/ { print; exit }
      $0 ~ /\\/ { print; exit }
      $0 !~ /^app\/storage($|\/)/ { print; exit }
    '
  )"

  if [ -n "${invalid_path}" ]; then
    echo "Unsafe path in storage archive: ${invalid_path}" >&2
    echo "Only entries below app/storage/ are accepted." >&2
    exit 1
  fi

  invalid_type="$(
    tar -tvzf "${archive}" | awk '
      substr($1, 1, 1) == "l" || substr($1, 1, 1) == "h" { print; exit }
    '
  )"

  if [ -n "${invalid_type}" ]; then
    echo "Unsafe link entry in storage archive: ${invalid_type}" >&2
    echo "Symlinks and hardlinks are not accepted during restore." >&2
    exit 1
  fi
}

while [ "$#" -gt 0 ]; do
  case "$1" in
    --dry-run)
      DRY_RUN=1
      shift
      ;;
    --yes)
      YES=1
      shift
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      if [ -n "${BACKUP_INPUT}" ]; then
        echo "Only one backup path can be provided." >&2
        usage
        exit 1
      fi
      BACKUP_INPUT="$1"
      shift
      ;;
  esac
done

if [ -z "${BACKUP_INPUT}" ]; then
  usage
  exit 1
fi

cd "${PROJECT_ROOT}"

if [ -f "${BACKUP_INPUT}" ]; then
  TMP_DIR="$(mktemp -d)"
  tar -xzf "${BACKUP_INPUT}" -C "${TMP_DIR}"
  FOUND_DATABASE="$(find "${TMP_DIR}" -mindepth 1 -maxdepth 2 -type f -name database.sql -print -quit)"
  if [ -z "${FOUND_DATABASE}" ]; then
    echo "No database.sql found in backup archive: ${BACKUP_INPUT}" >&2
    exit 1
  fi
  BACKUP_DIR="$(dirname "${FOUND_DATABASE}")"
elif [ -d "${BACKUP_INPUT}" ]; then
  BACKUP_DIR="${BACKUP_INPUT%/}"
else
  echo "Backup path not found: ${BACKUP_INPUT}" >&2
  exit 1
fi

DATABASE_DUMP="${BACKUP_DIR}/database.sql"
STORAGE_ARCHIVE="${BACKUP_DIR}/storage.tar.gz"

if [ ! -s "${DATABASE_DUMP}" ]; then
  echo "Missing or empty database dump: ${DATABASE_DUMP}" >&2
  exit 1
fi

if [ ! -f "${STORAGE_ARCHIVE}" ]; then
  echo "Missing storage archive: ${STORAGE_ARCHIVE}" >&2
  exit 1
fi

validate_storage_archive "${STORAGE_ARCHIVE}"

echo "Backup looks valid:"
echo "- database: ${DATABASE_DUMP}"
echo "- storage:  ${STORAGE_ARCHIVE}"

if [ "${DRY_RUN}" -eq 1 ]; then
  echo "Dry run only. No data was changed."
  exit 0
fi

cat <<'WARNING'

WARNING: This restore overwrites the current OpenHausakte database and app/storage files.
Run this only with a trusted backup and preferably after stopping user activity.

WARNING

if [ "${YES}" -ne 1 ]; then
  echo "Restore aborted. Re-run with --yes to confirm this destructive operation." >&2
  exit 1
fi

cat "${DATABASE_DUMP}" | docker compose exec -T db sh -c '
set -e
MYSQL_PWD="${MARIADB_PASSWORD}" mariadb -u "${MARIADB_USER}" "${MARIADB_DATABASE}"
'

cat "${STORAGE_ARCHIVE}" | docker compose exec -T app sh -c '
set -e
mkdir -p /var/www/html/app/storage
find /var/www/html/app/storage -mindepth 1 -maxdepth 1 -exec rm -rf {} +
tar -C /var/www/html -xzf -
mkdir -p /var/www/html/app/storage/uploads /var/www/html/app/storage/cache /var/www/html/app/storage/exports /var/www/html/app/storage/logs
chown -R www-data:www-data /var/www/html/app/storage
'

echo "Restore completed."
