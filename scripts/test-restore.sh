#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TEST_PROJECT_NAME="${TEST_COMPOSE_PROJECT_NAME:-openhausakte_restore_test}"
TEST_APP_PORT="${TEST_APP_PORT:-18081}"
BACKUP_INPUT=""
KEEP=0

usage() {
  cat <<'USAGE'
Usage:
  bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
  bash scripts/test-restore.sh --keep backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz

Environment:
  TEST_COMPOSE_PROJECT_NAME  Compose project for the isolated restore test.
  TEST_APP_PORT              Web port for the isolated test app. Default: 18081.

The test restores into separate Docker containers and volumes. It does not restore
into the normal local OpenHausakte database.
USAGE
}

while [ "$#" -gt 0 ]; do
  case "$1" in
    --keep)
      KEEP=1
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

case "${TEST_PROJECT_NAME}" in
  ""|openhausakte|main|default)
    echo "Refusing unsafe TEST_COMPOSE_PROJECT_NAME: ${TEST_PROJECT_NAME}" >&2
    exit 1
    ;;
esac

cd "${PROJECT_ROOT}"

if [ -f .env ]; then
  MAIN_APP_PORT="$(grep -E '^APP_PORT=' .env | tail -n1 | cut -d= -f2- | tr -d "'\"")"
  if [ -n "${MAIN_APP_PORT}" ] && [ "${TEST_APP_PORT}" = "${MAIN_APP_PORT}" ]; then
    echo "TEST_APP_PORT must not match the main APP_PORT (${MAIN_APP_PORT})." >&2
    exit 1
  fi
fi

env_value() {
  local key="$1"
  local value
  value="$(grep -E "^${key}=" .env | tail -n1 | cut -d= -f2- || true)"
  value="${value%\"}"
  value="${value#\"}"
  value="${value%\'}"
  value="${value#\'}"
  printf '%s' "${value}"
}

MAIN_COUNTS_SQL="SELECT CONCAT((SELECT COUNT(*) FROM objects), ':', (SELECT COUNT(*) FROM rooms), ':', (SELECT COUNT(*) FROM assets), ':', (SELECT COUNT(*) FROM documents));"

main_db_query() {
  docker compose exec -T db sh -c 'MYSQL_PWD="${MARIADB_PASSWORD}" mariadb -N -B -u "${MARIADB_USER}" "${MARIADB_DATABASE}" -e "$1"' _ "$1"
}

test_compose() {
  COMPOSE_PROJECT_NAME="${TEST_PROJECT_NAME}" APP_PORT="${TEST_APP_PORT}" docker compose -p "${TEST_PROJECT_NAME}" "$@"
}

test_db_query() {
  test_compose exec -T db sh -c 'MYSQL_PWD="${MARIADB_PASSWORD}" mariadb -N -B -u "${MARIADB_USER}" "${MARIADB_DATABASE}" -e "$1"' _ "$1"
}

http_code() {
  curl -sS -o "$1" -w '%{http_code}' "$2"
}

cleanup() {
  if [ "${KEEP}" -eq 1 ]; then
    echo "Keeping isolated restore test environment: ${TEST_PROJECT_NAME} on port ${TEST_APP_PORT}"
    return
  fi

  test_compose down -v --remove-orphans >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "Validating backup input..."
bash scripts/restore.sh --dry-run "${BACKUP_INPUT}" >/dev/null

echo "Capturing main database counts..."
MAIN_COUNTS_BEFORE="$(main_db_query "${MAIN_COUNTS_SQL}")"

echo "Preparing isolated compose project ${TEST_PROJECT_NAME} on port ${TEST_APP_PORT}..."
test_compose down -v --remove-orphans >/dev/null 2>&1 || true
test_compose up -d --build

echo "Waiting for isolated database..."
for _ in $(seq 1 60); do
  if test_compose exec -T db sh -c 'mariadb-admin ping -h 127.0.0.1 -u "${MARIADB_USER}" --password="${MARIADB_PASSWORD}" --silent' >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

test_compose exec -T db sh -c 'mariadb-admin ping -h 127.0.0.1 -u "${MARIADB_USER}" --password="${MARIADB_PASSWORD}" --silent' >/dev/null

echo "Restoring backup into isolated project..."
COMPOSE_PROJECT_NAME="${TEST_PROJECT_NAME}" APP_PORT="${TEST_APP_PORT}" bash scripts/restore.sh --yes "${BACKUP_INPUT}" >/tmp/openhausakte-restore-test.log

echo "Checking restored database and storage..."
TEST_COUNTS="$(test_db_query "${MAIN_COUNTS_SQL}")"
test_compose exec -T app test -d /var/www/html/app/storage/uploads

BASE_URL="http://localhost:${TEST_APP_PORT}"

echo "Waiting for isolated web app..."
LOGIN_HTTP=""
for _ in $(seq 1 60); do
  LOGIN_HTTP="$(http_code /tmp/openhausakte-restore-test-login-page.html "${BASE_URL}/login" || true)"
  if [ "${LOGIN_HTTP}" = "200" ]; then
    break
  fi
  sleep 1
done

if [ "${LOGIN_HTTP}" != "200" ]; then
  echo "Isolated login page did not become reachable. Last HTTP code: ${LOGIN_HTTP}" >&2
  exit 1
fi

COOKIE_FILE="$(mktemp)"
LOGIN_PAGE="$(mktemp)"
curl -sS -c "${COOKIE_FILE}" "${BASE_URL}/login" > "${LOGIN_PAGE}"
CSRF_TOKEN="$(perl -ne 'print "$1\n" if /name="_csrf_token" value="([^"]+)"/' "${LOGIN_PAGE}" | head -n1)"

if [ -z "${CSRF_TOKEN}" ]; then
  echo "Could not read CSRF token from isolated login page." >&2
  exit 1
fi

ADMIN_EMAIL="$(env_value ADMIN_EMAIL)"
ADMIN_PASSWORD="$(env_value ADMIN_PASSWORD)"

LOGIN_POST_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-login.out -w '%{http_code}' -b "${COOKIE_FILE}" -c "${COOKIE_FILE}" -X POST "${BASE_URL}/login" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "email=${ADMIN_EMAIL}" \
  --data-urlencode "password=${ADMIN_PASSWORD}")"

if [ "${LOGIN_POST_HTTP}" != "302" ] && [ "${LOGIN_POST_HTTP}" != "303" ]; then
  echo "Isolated login failed. HTTP code: ${LOGIN_POST_HTTP}" >&2
  exit 1
fi

DASHBOARD_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-dashboard.html -w '%{http_code}' -b "${COOKIE_FILE}" "${BASE_URL}/dashboard")"
if [ "${DASHBOARD_HTTP}" != "200" ]; then
  echo "Isolated dashboard failed. HTTP code: ${DASHBOARD_HTTP}" >&2
  exit 1
fi

ACTIVE_OBJECT_ID="$(test_db_query "SELECT COALESCE((SELECT id FROM objects WHERE is_active = 1 ORDER BY id ASC LIMIT 1), '');")"
ACTIVE_ROOM_ID="$(test_db_query "SELECT COALESCE((SELECT r.id FROM rooms r INNER JOIN objects o ON o.id = r.object_id WHERE r.is_active = 1 AND o.is_active = 1 ORDER BY r.id ASC LIMIT 1), '');")"
ACTIVE_ASSET_ID="$(test_db_query "SELECT COALESCE((SELECT a.id FROM assets a INNER JOIN rooms r ON r.id = a.room_id INNER JOIN objects o ON o.id = r.object_id WHERE a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1 ORDER BY a.id ASC LIMIT 1), '');")"
ACTIVE_DOCUMENT_ID="$(test_db_query "SELECT COALESCE((SELECT d.id FROM documents d WHERE d.is_active = 1 ORDER BY d.id ASC LIMIT 1), '');")"

if [ -n "${ACTIVE_OBJECT_ID}" ]; then
  OBJECT_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-object.html -w '%{http_code}' -b "${COOKIE_FILE}" "${BASE_URL}/objects/show?id=${ACTIVE_OBJECT_ID}")"
  [ "${OBJECT_HTTP}" = "200" ] || { echo "Restored object page failed: ${OBJECT_HTTP}" >&2; exit 1; }
fi

if [ -n "${ACTIVE_ROOM_ID}" ]; then
  ROOM_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-room.html -w '%{http_code}' -b "${COOKIE_FILE}" "${BASE_URL}/assets?room_id=${ACTIVE_ROOM_ID}")"
  [ "${ROOM_HTTP}" = "200" ] || { echo "Restored room asset list failed: ${ROOM_HTTP}" >&2; exit 1; }
fi

if [ -n "${ACTIVE_ASSET_ID}" ]; then
  ASSET_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-asset.html -w '%{http_code}' -b "${COOKIE_FILE}" "${BASE_URL}/assets/show?id=${ACTIVE_ASSET_ID}")"
  [ "${ASSET_HTTP}" = "200" ] || { echo "Restored asset page failed: ${ASSET_HTTP}" >&2; exit 1; }
fi

if [ -n "${ACTIVE_DOCUMENT_ID}" ]; then
  DOCUMENT_HTTP="$(curl -sS -o /tmp/openhausakte-restore-test-document.out -w '%{http_code}' -b "${COOKIE_FILE}" "${BASE_URL}/documents/download?id=${ACTIVE_DOCUMENT_ID}")"
  [ "${DOCUMENT_HTTP}" = "200" ] || { echo "Restored document download failed: ${DOCUMENT_HTTP}" >&2; exit 1; }
fi

MAIN_COUNTS_AFTER="$(main_db_query "${MAIN_COUNTS_SQL}")"
if [ "${MAIN_COUNTS_BEFORE}" != "${MAIN_COUNTS_AFTER}" ]; then
  echo "Main database counts changed during isolated restore test." >&2
  echo "Before: ${MAIN_COUNTS_BEFORE}" >&2
  echo "After:  ${MAIN_COUNTS_AFTER}" >&2
  exit 1
fi

rm -f "${COOKIE_FILE}" "${LOGIN_PAGE}"

echo "Restore test passed."
echo "Main database counts: ${MAIN_COUNTS_AFTER}"
echo "Restored test counts: ${TEST_COUNTS}"
echo "Checked pages for object=${ACTIVE_OBJECT_ID:-none}, room=${ACTIVE_ROOM_ID:-none}, asset=${ACTIVE_ASSET_ID:-none}, document=${ACTIVE_DOCUMENT_ID:-none}"
