#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

env_value() {
  local key="$1"
  local fallback="$2"
  if [ -f "${PROJECT_ROOT}/.env" ]; then
    local value
    value="$(awk -F= -v key="$key" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' "${PROJECT_ROOT}/.env")"
    if [ -n "${value}" ]; then
      printf '%s' "${value}"
      return
    fi
  fi
  printf '%s' "${fallback}"
}

APP_PORT_VALUE="$(env_value APP_PORT "${APP_PORT:-8080}")"
BASE_URL="${1:-${SMOKE_BASE_URL:-http://localhost:${APP_PORT_VALUE}}}"
BASE_URL="${BASE_URL%/}"

PWA_SHELL_PATHS=(
  "/service-worker.js"
  "/offline.html"
  "/assets/css/app.css"
  "/assets/css/app.css?v=pwa-smoke"
  "/assets/js/app.js"
  "/assets/js/app.js?v=pwa-smoke"
  "/assets/js/statistics.js"
  "/assets/js/statistics.js?v=pwa-smoke"
  "/assets/vendor/chart.umd.min.js"
  "/assets/vendor/chart.umd.min.js?v=pwa-smoke"
  "/manifest.json"
  "/favicon.ico"
  "/assets/icons/icon-16.png"
  "/assets/icons/icon-32.png"
  "/assets/icons/apple-touch-icon-180.png"
  "/assets/icons/icon-192.png"
  "/assets/icons/icon-512.png"
  "/assets/icons/icon-maskable-512.png"
  "/assets/icons/badge-96.png"
)

expected_content_type() {
  case "$1" in
    *.css)
      printf 'text/css'
      ;;
    *.js)
      printf 'javascript'
      ;;
    *.json)
      printf 'application/json'
      ;;
    *.ico)
      printf 'image/'
      ;;
    *.png)
      printf 'image/png'
      ;;
    *.html)
      printf 'text/html'
      ;;
    *)
      printf ''
      ;;
  esac
}

echo "OpenHausakte PWA shell smoke against ${BASE_URL}"

for path in "${PWA_SHELL_PATHS[@]}"; do
  headers_file="$(mktemp)"
  body_file="$(mktemp)"
  status="$(curl -sS -L -D "${headers_file}" -o "${body_file}" -w '%{http_code}' "${BASE_URL}${path}")"
  content_type="$(awk -F': ' 'tolower($1) == "content-type" { value=$2 } END { gsub(/\r/, "", value); print value }' "${headers_file}")"
  rm -f "${headers_file}" "${body_file}"

  if [ "${status}" != "200" ]; then
    echo "PWA shell smoke failed: ${path} expected 200, got ${status}" >&2
    exit 1
  fi

  expected_type="$(expected_content_type "${path}")"
  if [ -n "${expected_type}" ] && [[ "${content_type}" != *"${expected_type}"* ]]; then
    echo "PWA shell smoke failed: ${path} expected content type containing ${expected_type}, got ${content_type:-missing}" >&2
    exit 1
  fi
done

echo "OpenHausakte PWA shell smoke passed."
