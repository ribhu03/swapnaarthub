#!/bin/bash
# ============================================================
# Swapna Art Hub – Health Check Script
# ============================================================
# Usage:
#   ./scripts/health-check.sh
#
# Checks:
#   - All containers are running (mysql, wordpress, nginx, redis)
#   - HTTP 200 from localhost
#   - MySQL connectivity via mysqladmin ping
#   - Redis connectivity via redis-cli ping
#   - WordPress core checksum verification
#   - Disk usage of uploads volume
#
# Exit codes:
#   0 – all checks passed
#   1 – one or more checks failed

set -euo pipefail

# ----------------------------------------------------------
# Colours
# ----------------------------------------------------------
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BOLD='\033[1m'
RESET='\033[0m'

# ----------------------------------------------------------
# Logging helpers
# ----------------------------------------------------------
log()  { echo -e "$(date '+%Y-%m-%d %H:%M:%S')  $*"; }
pass() { echo -e "  ${GREEN}[PASS]${RESET} $*"; }
fail() { echo -e "  ${RED}[FAIL]${RESET} $*"; FAILURES=$(( FAILURES + 1 )); }
warn() { echo -e "  ${YELLOW}[WARN]${RESET} $*"; }

FAILURES=0

# ----------------------------------------------------------
# Script directory / project root
# ----------------------------------------------------------
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

# ----------------------------------------------------------
# Load environment variables
# ----------------------------------------------------------
ENV_FILE="${PROJECT_ROOT}/.env"
if [[ -f "${ENV_FILE}" ]]; then
  set -a
  # shellcheck source=/dev/null
  source "${ENV_FILE}"
  set +a
fi

# Defaults
MYSQL_ROOT_PASSWORD="${MYSQL_ROOT_PASSWORD:-}"
REDIS_PASSWORD="${REDIS_PASSWORD:-}"
NGINX_HTTP_PORT="${NGINX_HTTP_PORT:-80}"
DISK_WARN_THRESHOLD="${DISK_WARN_THRESHOLD:-80}"

# ----------------------------------------------------------
# Header
# ----------------------------------------------------------
echo ""
log "${BOLD}=== Swapna Art Hub Health Check ===${RESET}"
echo ""

cd "${PROJECT_ROOT}"

# ----------------------------------------------------------
# Check 1: Container status
# ----------------------------------------------------------
log "${BOLD}Containers${RESET}"

for CONTAINER in mysql wordpress nginx redis; do
  STATUS="$(docker compose ps --format '{{.Name}} {{.Status}}' 2>/dev/null | grep "sah_${CONTAINER}" || echo "")"
  if echo "${STATUS}" | grep -qi "up"; then
    pass "Container sah_${CONTAINER} is running"
  else
    fail "Container sah_${CONTAINER} is NOT running (status: '${STATUS}')"
  fi
done

echo ""

# ----------------------------------------------------------
# Check 2: HTTP response
# ----------------------------------------------------------
log "${BOLD}HTTP Check${RESET}"

HTTP_CODE="$(curl -s -o /dev/null -w '%{http_code}' \
  --max-time 10 \
  "http://localhost:${NGINX_HTTP_PORT}" 2>/dev/null || echo "000")"

if [[ "${HTTP_CODE}" == "200" || "${HTTP_CODE}" == "301" || "${HTTP_CODE}" == "302" ]]; then
  pass "HTTP check: localhost:${NGINX_HTTP_PORT} returned ${HTTP_CODE}"
else
  fail "HTTP check: localhost:${NGINX_HTTP_PORT} returned ${HTTP_CODE} (expected 200/301/302)"
fi

echo ""

# ----------------------------------------------------------
# Check 3: MySQL connectivity
# ----------------------------------------------------------
log "${BOLD}Database (MySQL)${RESET}"

if [[ -n "${MYSQL_ROOT_PASSWORD}" ]]; then
  MYSQL_PING="$(docker compose exec -T mysql \
    mysqladmin ping -u root -p"${MYSQL_ROOT_PASSWORD}" --silent 2>/dev/null || echo "failed")"
  if echo "${MYSQL_PING}" | grep -qi "alive"; then
    pass "MySQL mysqladmin ping: OK"
  else
    fail "MySQL mysqladmin ping: FAILED (${MYSQL_PING})"
  fi
else
  warn "MYSQL_ROOT_PASSWORD not set – skipping MySQL ping test"
fi

echo ""

# ----------------------------------------------------------
# Check 4: Redis connectivity
# ----------------------------------------------------------
log "${BOLD}Redis${RESET}"

if [[ -n "${REDIS_PASSWORD}" ]]; then
  REDIS_PING="$(docker compose exec -T redis \
    redis-cli -a "${REDIS_PASSWORD}" ping 2>/dev/null || echo "failed")"
else
  REDIS_PING="$(docker compose exec -T redis \
    redis-cli ping 2>/dev/null || echo "failed")"
fi

if echo "${REDIS_PING}" | grep -qi "pong"; then
  pass "Redis ping: PONG received"
else
  fail "Redis ping: FAILED (${REDIS_PING})"
fi

echo ""

# ----------------------------------------------------------
# Check 5: WordPress core checksums
# ----------------------------------------------------------
log "${BOLD}WordPress Core Integrity${RESET}"

WP_CHECK="$(docker compose run --rm \
  wpcli \
  core verify-checksums --allow-root 2>&1 || echo "FAILED")"

if echo "${WP_CHECK}" | grep -qi "success"; then
  pass "WordPress core checksums: OK"
elif echo "${WP_CHECK}" | grep -qi "FAILED\|error\|Warning"; then
  fail "WordPress core checksums: FAILED"
  echo "    ${WP_CHECK}"
else
  warn "WordPress core verify-checksums output unclear: ${WP_CHECK}"
fi

echo ""

# ----------------------------------------------------------
# Check 6: Disk usage of uploads volume
# ----------------------------------------------------------
log "${BOLD}Disk Usage${RESET}"

UPLOADS_USAGE="$(docker compose exec -T wordpress \
  df -h /var/www/html/wp-content/uploads 2>/dev/null \
  | tail -1 | awk '{print $5}' | tr -d '%' || echo "")"

if [[ -n "${UPLOADS_USAGE}" ]]; then
  if [[ "${UPLOADS_USAGE}" -ge "${DISK_WARN_THRESHOLD}" ]]; then
    fail "Uploads volume disk usage: ${UPLOADS_USAGE}% (threshold: ${DISK_WARN_THRESHOLD}%)"
  elif [[ "${UPLOADS_USAGE}" -ge $(( DISK_WARN_THRESHOLD - 10 )) ]]; then
    warn "Uploads volume disk usage: ${UPLOADS_USAGE}% (approaching ${DISK_WARN_THRESHOLD}% threshold)"
  else
    pass "Uploads volume disk usage: ${UPLOADS_USAGE}%"
  fi
else
  warn "Could not determine uploads volume disk usage"
fi

# Also check host disk usage for the project directory
HOST_USAGE="$(df -h "${PROJECT_ROOT}" | tail -1 | awk '{print $5}' | tr -d '%')"
if [[ -n "${HOST_USAGE}" ]]; then
  if [[ "${HOST_USAGE}" -ge "${DISK_WARN_THRESHOLD}" ]]; then
    fail "Host disk usage (${PROJECT_ROOT}): ${HOST_USAGE}% (threshold: ${DISK_WARN_THRESHOLD}%)"
  else
    pass "Host disk usage: ${HOST_USAGE}%"
  fi
fi

echo ""

# ----------------------------------------------------------
# Summary
# ----------------------------------------------------------
log "${BOLD}=== Summary ===${RESET}"

if [[ "${FAILURES}" -eq 0 ]]; then
  echo -e "  ${GREEN}${BOLD}All checks passed.${RESET}"
  echo ""
  exit 0
else
  echo -e "  ${RED}${BOLD}${FAILURES} check(s) FAILED.${RESET}"
  echo ""
  exit 1
fi
