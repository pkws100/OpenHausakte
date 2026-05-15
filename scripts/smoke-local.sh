#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
COOKIE_JAR="$(mktemp)"
RESPONSE_FILE="$(mktemp)"
PDF_FILE="$(mktemp "${TMPDIR:-/tmp}/oha-smoke-pdf.XXXXXX")"
mv "${PDF_FILE}" "${PDF_FILE}.pdf"
PDF_FILE="${PDF_FILE}.pdf"
RUN_ID="codex-smoke-$(date +%Y%m%d%H%M%S)-$$"

OBJECT_ID=""
ROOM_ID=""
ASSET_ID=""
DOCUMENT_ID=""
RULE_ID=""

cd "${PROJECT_ROOT}"

cleanup() {
  rm -f "${COOKIE_JAR}" "${RESPONSE_FILE}" "${PDF_FILE}"

  if [ -n "${OBJECT_ID}${ROOM_ID}${ASSET_ID}${DOCUMENT_ID}${RULE_ID}" ]; then
    docker compose exec -T app php -r '
require "vendor/autoload.php";
$pdo = \OpenHausakte\Core\Database::connection();
$ids = [
    "object" => (int) ($argv[1] ?? 0),
    "room" => (int) ($argv[2] ?? 0),
    "asset" => (int) ($argv[3] ?? 0),
    "document" => (int) ($argv[4] ?? 0),
    "rule" => (int) ($argv[5] ?? 0),
];
if ($ids["document"] > 0) {
    $pdo->prepare("UPDATE documents SET is_active = 0, updated_at = NOW() WHERE id = ?")->execute([$ids["document"]]);
}
if ($ids["rule"] > 0) {
    $pdo->prepare("UPDATE maintenance_rules SET is_active = 0, updated_at = NOW() WHERE id = ?")->execute([$ids["rule"]]);
}
if ($ids["asset"] > 0) {
    $pdo->prepare("UPDATE assets SET is_active = 0, status = \"archived\", updated_at = NOW() WHERE id = ?")->execute([$ids["asset"]]);
}
if ($ids["room"] > 0) {
    $pdo->prepare("UPDATE rooms SET is_active = 0, updated_at = NOW() WHERE id = ?")->execute([$ids["room"]]);
}
if ($ids["object"] > 0) {
    $pdo->prepare("UPDATE objects SET is_active = 0, updated_at = NOW() WHERE id = ?")->execute([$ids["object"]]);
}
' "${OBJECT_ID:-0}" "${ROOM_ID:-0}" "${ASSET_ID:-0}" "${DOCUMENT_ID:-0}" "${RULE_ID:-0}" >/dev/null 2>&1 || true
  fi
}
trap cleanup EXIT

env_value() {
  local key="$1"
  local fallback="$2"
  if [ -f .env ]; then
    local value
    value="$(awk -F= -v key="$key" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' .env)"
    if [ -n "${value}" ]; then
      printf '%s' "${value}"
      return
    fi
  fi
  printf '%s' "${fallback}"
}

APP_PORT_VALUE="$(env_value APP_PORT 8080)"
BASE_URL="${SMOKE_BASE_URL:-http://localhost:${APP_PORT_VALUE}}"
ADMIN_EMAIL_VALUE="${SMOKE_ADMIN_EMAIL:-$(env_value ADMIN_EMAIL admin@example.local)}"
ADMIN_PASSWORD_VALUE="${SMOKE_ADMIN_PASSWORD:-$(env_value ADMIN_PASSWORD change_admin_password)}"

extract_csrf() {
  sed -n 's/.*name="_csrf_token" value="\([^"]*\)".*/\1/p' "${RESPONSE_FILE}" | head -n1
}

status_get() {
  curl -sS -o /dev/null -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "$1"
}

status_head() {
  curl -sS -I -o /dev/null -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "$1"
}

expect_status() {
  local expected="$1"
  local actual="$2"
  local label="$3"
  if [ "${actual}" != "${expected}" ]; then
    echo "Smoke failed: ${label} expected ${expected}, got ${actual}" >&2
    exit 1
  fi
}

post_form() {
  local url="$1"
  shift
  curl -sS -i -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -o "${RESPONSE_FILE}" -w '%{http_code}' -X POST "$@" "${url}"
}

location_id() {
  tr -d '\r' < "${RESPONSE_FILE}" \
    | sed -n '/^[Ll]ocation:/s/.*[?&]id=\([0-9][0-9]*\).*/\1/p' \
    | head -n1
}

db_scalar() {
  local code="$1"
  shift
  docker compose exec -T app php -r "$code" "$@"
}

echo '%PDF-1.4
1 0 obj
<< /Type /Catalog /Pages 2 0 R >>
endobj
2 0 obj
<< /Type /Pages /Kids [3 0 R] /Count 1 >>
endobj
3 0 obj
<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>
endobj
trailer
<< /Root 1 0 R >>
%%EOF' > "${PDF_FILE}"

echo "OpenHausakte local smoke against ${BASE_URL}"

bash scripts/smoke-pwa-shell.sh "${BASE_URL}"

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -c "${COOKIE_JAR}" "${BASE_URL}/login")" "GET /login"
CSRF_TOKEN="$(extract_csrf)"
if [ -z "${CSRF_TOKEN}" ]; then
  echo "Smoke failed: login CSRF token missing" >&2
  exit 1
fi
expect_status "302" "$(curl -sS -o /dev/null -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/storage/overview")" "GET /storage/overview without login"

LOGIN_STATUS="$(post_form "${BASE_URL}/login" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "email=${ADMIN_EMAIL_VALUE}" \
  --data-urlencode "password=${ADMIN_PASSWORD_VALUE}")"
expect_status "303" "${LOGIN_STATUS}" "POST /login"

for path in /dashboard /storage/overview /objects /rooms/overview /assets/overview /maintenance /maintenance?filter=missing_rules /settings /search?q=smoke /objects/import /settings/push/public-key; do
  expect_status "200" "$(status_get "${BASE_URL}${path}")" "GET ${path}"
done

expect_status "403" "$(curl -sS -o /dev/null -w '%{http_code}' -b "${COOKIE_JAR}" -X POST "${BASE_URL}/objects/delete")" "POST /objects/delete without CSRF"
expect_status "200" "$(status_head "${BASE_URL}/dashboard")" "HEAD /dashboard"
expect_status "200" "$(status_head "${BASE_URL}/storage/overview")" "HEAD /storage/overview"

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/objects/new")" "GET /objects/new"
CSRF_TOKEN="$(extract_csrf)"
OBJECT_STATUS="$(post_form "${BASE_URL}/objects" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "name=${RUN_ID} Objekt" \
  --data-urlencode "address_line1=Qualitaetsweg 1" \
  --data-urlencode "postal_code=00000" \
  --data-urlencode "city=Smokehausen" \
  --data-urlencode "country=Testland")"
expect_status "303" "${OBJECT_STATUS}" "POST /objects"
OBJECT_ID="$(location_id "/objects/show")"
if [ -z "${OBJECT_ID}" ]; then
  echo "Smoke failed: object id not found in redirect" >&2
  exit 1
fi

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/rooms/new?object_id=${OBJECT_ID}")" "GET /rooms/new"
CSRF_TOKEN="$(extract_csrf)"
ROOM_STATUS="$(post_form "${BASE_URL}/rooms" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "object_id=${OBJECT_ID}" \
  --data-urlencode "name=${RUN_ID} Raum" \
  --data-urlencode "description=Smoke Raum" \
  --data-urlencode "sort_order=999")"
expect_status "303" "${ROOM_STATUS}" "POST /rooms"
ROOM_ID="$(db_scalar 'require "vendor/autoload.php"; $pdo = \OpenHausakte\Core\Database::connection(); $stmt = $pdo->prepare("SELECT id FROM rooms WHERE object_id = ? AND name = ? AND is_active = 1 ORDER BY id DESC LIMIT 1"); $stmt->execute([(int) $argv[1], $argv[2]]); echo (string) $stmt->fetchColumn();' "${OBJECT_ID}" "${RUN_ID} Raum")"
if [ -z "${ROOM_ID}" ]; then
  echo "Smoke failed: room id not found" >&2
  exit 1
fi

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/assets/new?room_id=${ROOM_ID}")" "GET /assets/new"
CSRF_TOKEN="$(extract_csrf)"
ASSET_STATUS="$(post_form "${BASE_URL}/assets" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "room_id=${ROOM_ID}" \
  --data-urlencode "name=${RUN_ID} Geraet" \
  --data-urlencode "manufacturer=Smoke" \
  --data-urlencode "model=QA-1" \
  --data-urlencode "serial_number=SN-${RUN_ID}" \
  --data-urlencode "inventory_number=INV-${RUN_ID}" \
  --data-urlencode "status=active")"
expect_status "303" "${ASSET_STATUS}" "POST /assets"
ASSET_ID="$(location_id "/assets/show")"
if [ -z "${ASSET_ID}" ]; then
  echo "Smoke failed: asset id not found in redirect" >&2
  exit 1
fi

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/maintenance-rules/new?asset_id=${ASSET_ID}")" "GET /maintenance-rules/new"
CSRF_TOKEN="$(extract_csrf)"
RULE_STATUS="$(post_form "${BASE_URL}/maintenance-rules" \
  --data-urlencode "_csrf_token=${CSRF_TOKEN}" \
  --data-urlencode "asset_id=${ASSET_ID}" \
  --data-urlencode "title=${RUN_ID} Wartung" \
  --data-urlencode "interval_value=30" \
  --data-urlencode "interval_unit=days" \
  --data-urlencode "next_due_at=$(date +%Y-%m-%d)")"
expect_status "303" "${RULE_STATUS}" "POST /maintenance-rules"
RULE_ID="$(db_scalar 'require "vendor/autoload.php"; $pdo = \OpenHausakte\Core\Database::connection(); $stmt = $pdo->prepare("SELECT id FROM maintenance_rules WHERE asset_id = ? AND title = ? AND is_active = 1 ORDER BY id DESC LIMIT 1"); $stmt->execute([(int) $argv[1], $argv[2]]); echo (string) $stmt->fetchColumn();' "${ASSET_ID}" "${RUN_ID} Wartung")"

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/documents/new?asset_id=${ASSET_ID}")" "GET /documents/new"
CSRF_TOKEN="$(extract_csrf)"
DOC_STATUS="$(curl -sS -i -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -o "${RESPONSE_FILE}" -w '%{http_code}' \
  -F "_csrf_token=${CSRF_TOKEN}" \
  -F "target_type=asset" \
  -F "target_id=${ASSET_ID}" \
  -F "document_type=invoice" \
  -F "title=${RUN_ID} Dokument" \
  -F "document=@${PDF_FILE};type=application/pdf;filename=${RUN_ID}.pdf" \
  "${BASE_URL}/documents")"
expect_status "303" "${DOC_STATUS}" "POST /documents PDF"
DOCUMENT_ID="$(db_scalar 'require "vendor/autoload.php"; $pdo = \OpenHausakte\Core\Database::connection(); $stmt = $pdo->prepare("SELECT id FROM documents WHERE related_type = \"asset\" AND related_id = ? AND title = ? AND is_active = 1 ORDER BY id DESC LIMIT 1"); $stmt->execute([(int) $argv[1], $argv[2]]); echo (string) $stmt->fetchColumn();' "${ASSET_ID}" "${RUN_ID} Dokument")"
if [ -z "${DOCUMENT_ID}" ]; then
  echo "Smoke failed: document id not found" >&2
  exit 1
fi

for path in \
  "/objects/show?id=${OBJECT_ID}" \
  "/rooms?object_id=${OBJECT_ID}" \
  "/assets?room_id=${ROOM_ID}" \
  "/assets/show?id=${ASSET_ID}" \
  "/assets/print?id=${ASSET_ID}" \
  "/rooms/print?id=${ROOM_ID}" \
  "/objects/print?id=${OBJECT_ID}" \
  "/documents/download?id=${DOCUMENT_ID}" \
  "/search?q=${RUN_ID}" \
  "/maintenance?filter=due"; do
  expect_status "200" "$(status_get "${BASE_URL}${path}")" "GET ${path}"
done

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/dashboard")" "GET /dashboard with upload storage stats"
if ! grep -q 'Dateien' "${RESPONSE_FILE}"; then
  echo "Smoke failed: dashboard upload storage card missing" >&2
  exit 1
fi
if ! grep -q '/storage/overview' "${RESPONSE_FILE}"; then
  echo "Smoke failed: dashboard upload storage card is not linked" >&2
  exit 1
fi

expect_status "200" "$(curl -sS -o "${RESPONSE_FILE}" -w '%{http_code}' -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/storage/overview")" "GET /storage/overview details"
if ! grep -q 'Dateitypen' "${RESPONSE_FILE}" || ! grep -q 'PDF' "${RESPONSE_FILE}" || grep -q 'uploads/' "${RESPONSE_FILE}"; then
  echo "Smoke failed: storage overview content invalid" >&2
  exit 1
fi
if ! grep -q "/assets/show?id=${ASSET_ID}" "${RESPONSE_FILE}" || ! grep -q "/documents/download?id=${DOCUMENT_ID}" "${RESPONSE_FILE}"; then
  echo "Smoke failed: storage overview context/download links missing" >&2
  exit 1
fi
expect_status "200" "$(status_get "${BASE_URL}/assets/show?id=${ASSET_ID}")" "GET storage context link target"
expect_status "200" "$(status_head "${BASE_URL}/documents/download?id=${DOCUMENT_ID}")" "HEAD storage download link target"

EXPECT_DOC_TYPE="$(curl -sS -I -b "${COOKIE_JAR}" "${BASE_URL}/documents/download?id=${DOCUMENT_ID}" | tr -d '\r' | awk -F': ' 'tolower($1) == "content-type" { print $2; exit }')"
if [ "${EXPECT_DOC_TYPE}" != "application/pdf" ]; then
  echo "Smoke failed: document content type expected application/pdf, got ${EXPECT_DOC_TYPE}" >&2
  exit 1
fi

ASSET_QR_TOKEN="$(db_scalar 'require "vendor/autoload.php"; $pdo = \OpenHausakte\Core\Database::connection(); $stmt = $pdo->prepare("SELECT qr_token FROM assets WHERE id = ?"); $stmt->execute([(int) $argv[1]]); echo (string) $stmt->fetchColumn();' "${ASSET_ID}")"
expect_status "302" "$(status_get "${BASE_URL}/qr/asset?token=${ASSET_QR_TOKEN}")" "GET /qr/asset"
expect_status "200" "$(status_head "${BASE_URL}/objects/export-bundle?id=${OBJECT_ID}")" "HEAD /objects/export-bundle"
expect_status "200" "$(status_head "${BASE_URL}/documents/download?id=${DOCUMENT_ID}")" "HEAD /documents/download"

docker compose exec -T app php app/bin/send-maintenance-reminders.php --dry-run --channel=all --limit=5 >/dev/null

echo "OpenHausakte local smoke passed (${RUN_ID})."
