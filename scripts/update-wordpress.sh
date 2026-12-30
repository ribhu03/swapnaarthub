#!/bin/bash
# ============================================================
# Swapna Art Hub – WordPress Update Script
# ============================================================
# Usage:
#   ./scripts/update-wordpress.sh
#
# What this script does:
#   1. Puts site in maintenance mode
#   2. Backs up the site (calls backup.sh)
#   3. Updates WordPress core
#   4. Updates all plugins
#   5. Updates all themes
#   6. Runs database upgrade
#   7. Clears all caches
#   8. Removes maintenance mode
#   9. Runs health check
#  10. Sends update report to admin email
#
# ⚠️  Run during low-traffic periods. The site will be in
#     maintenance mode for the duration of the update.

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
log()  { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${GREEN}[INFO]${RESET}  $*"; }
warn() { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${YELLOW}[WARN]${RESET}  $*"; }
err()  { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${RED}[ERROR]${RESET} $*" >&2; }
die()  { err "$*"; exit 1; }
step() { echo -e "\n$(date '+%Y-%m-%d %H:%M:%S') ${BOLD}--- $* ---${RESET}"; }

# ----------------------------------------------------------
# Script directory / project root
# ----------------------------------------------------------
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

# ----------------------------------------------------------
# Load environment variables
# ----------------------------------------------------------
ENV_FILE="${PROJECT_ROOT}/.env"
if [[ ! -f "${ENV_FILE}" ]]; then
  die ".env file not found at ${ENV_FILE}."
fi
set -a
# shellcheck source=/dev/null
source "${ENV_FILE}"
set +a
log "Loaded environment from ${ENV_FILE}"

: "${WP_ADMIN_EMAIL:?WP_ADMIN_EMAIL must be set in .env}"

WP_ENV="${WP_ENV:-development}"
MAINTENANCE_FILE="${PROJECT_ROOT}/.maintenance"
UPDATE_LOG="${PROJECT_ROOT}/update-report_$(date '+%Y-%m-%d_%H-%M-%S').txt"

# Redirect output to both stdout and update report file
exec > >(tee "${UPDATE_LOG}") 2>&1

# ----------------------------------------------------------
# WP-CLI helper
# ----------------------------------------------------------
cd "${PROJECT_ROOT}"
wpcli() {
  docker compose run --rm wpcli "$@" --allow-root
}

# ----------------------------------------------------------
# Ensure maintenance mode is removed on script exit
# ----------------------------------------------------------
remove_maintenance() {
  if [[ -f "${MAINTENANCE_FILE}" ]]; then
    log "Removing maintenance mode..."
    rm -f "${MAINTENANCE_FILE}"
    log "Maintenance mode removed"
  fi
}
trap remove_maintenance EXIT

# ----------------------------------------------------------
# Step 1: Put site in maintenance mode
# ----------------------------------------------------------
step "Enabling maintenance mode"

# WordPress checks for .maintenance file in ABSPATH
# We write it into the wordpress_data volume via the container
docker compose exec -T wordpress \
  sh -c "echo '<?php \$upgrading = time(); ?>' > /var/www/html/.maintenance" \
  || die "Failed to create .maintenance file in WordPress container"

# Also create locally for reference
echo '<?php $upgrading = time(); ?>' > "${MAINTENANCE_FILE}"

log "Maintenance mode enabled"

# ----------------------------------------------------------
# Step 2: Backup before updating
# ----------------------------------------------------------
step "Creating pre-update backup"

if [[ -x "${SCRIPT_DIR}/backup.sh" ]]; then
  "${SCRIPT_DIR}/backup.sh" \
    || die "Backup failed – aborting update. Remove .maintenance manually if needed."
  log "Pre-update backup complete"
else
  warn "backup.sh not found or not executable – proceeding without backup"
fi

# ----------------------------------------------------------
# Step 3: Update WordPress core
# ----------------------------------------------------------
step "Updating WordPress core"

CORE_BEFORE="$(wpcli core version 2>/dev/null || echo 'unknown')"
log "Current WordPress version: ${CORE_BEFORE}"

wpcli core update \
  || warn "WordPress core update failed or already up to date"

CORE_AFTER="$(wpcli core version 2>/dev/null || echo 'unknown')"
log "WordPress version after update: ${CORE_AFTER}"

if [[ "${CORE_BEFORE}" != "${CORE_AFTER}" ]]; then
  log "Core updated: ${CORE_BEFORE} → ${CORE_AFTER}"
else
  log "Core already up to date (${CORE_AFTER})"
fi

# ----------------------------------------------------------
# Step 4: Update all plugins
# ----------------------------------------------------------
step "Updating plugins"

PLUGIN_UPDATE_OUTPUT="$(wpcli plugin update --all --format=table 2>&1 || echo 'No updates available or update failed')"
log "Plugin update output:"
echo "${PLUGIN_UPDATE_OUTPUT}"

# ----------------------------------------------------------
# Step 5: Update all themes
# ----------------------------------------------------------
step "Updating themes"

THEME_UPDATE_OUTPUT="$(wpcli theme update --all --format=table 2>&1 || echo 'No updates available or update failed')"
log "Theme update output:"
echo "${THEME_UPDATE_OUTPUT}"

# ----------------------------------------------------------
# Step 6: Run database upgrade
# ----------------------------------------------------------
step "Running database upgrade"

wpcli core update-db \
  || warn "Database upgrade command failed (may be already up to date)"

log "Database upgrade complete"

# ----------------------------------------------------------
# Step 7: Clear all caches
# ----------------------------------------------------------
step "Clearing caches"

# WordPress object cache
wpcli cache flush \
  || warn "Object cache flush failed"
log "Object cache flushed"

# WooCommerce transients
wpcli wc tool run clear_transients --user=1 2>/dev/null \
  || wpcli transient delete --all 2>/dev/null \
  || warn "WooCommerce transient clear failed (non-fatal)"
log "WooCommerce transients cleared"

# Rewrite rules
wpcli rewrite flush \
  || warn "Rewrite flush failed"
log "Rewrite rules flushed"

# Redis: disable + re-enable to clear and re-warm
wpcli redis disable 2>/dev/null || true
wpcli redis enable 2>/dev/null \
  || warn "Redis cache re-enable failed (non-fatal)"
log "Redis cache reset"

# ----------------------------------------------------------
# Step 8: Remove maintenance mode
# ----------------------------------------------------------
step "Removing maintenance mode"

docker compose exec -T wordpress \
  rm -f /var/www/html/.maintenance \
  || warn "Could not remove .maintenance from container (non-fatal)"

rm -f "${MAINTENANCE_FILE}"
log "Maintenance mode removed"

# ----------------------------------------------------------
# Step 9: Health check
# ----------------------------------------------------------
step "Running health check"

HEALTH_STATUS="PASS"
if [[ -x "${SCRIPT_DIR}/health-check.sh" ]]; then
  "${SCRIPT_DIR}/health-check.sh" \
    || HEALTH_STATUS="FAIL"
else
  warn "health-check.sh not found – skipping"
  HEALTH_STATUS="SKIP"
fi

# ----------------------------------------------------------
# Step 10: Send update report to admin email
# ----------------------------------------------------------
step "Sending update report"

SITE_NAME="${SITE_URL:-Swapna Art Hub}"
SUBJECT="WordPress Update Report – $(date '+%Y-%m-%d') – ${HEALTH_STATUS}"

REPORT_BODY="WordPress Update Report
=======================
Date:         $(date '+%Y-%m-%d %H:%M:%S')
Site:         ${SITE_NAME}
Environment:  ${WP_ENV}

Versions
--------
WordPress: ${CORE_BEFORE} → ${CORE_AFTER}

Plugins Updated
---------------
${PLUGIN_UPDATE_OUTPUT}

Themes Updated
--------------
${THEME_UPDATE_OUTPUT}

Health Check: ${HEALTH_STATUS}

Full log: ${UPDATE_LOG}
"

# Try wp mail send (requires SMTP configured)
if wpcli eval "wp_mail( '${WP_ADMIN_EMAIL}', '${SUBJECT}', '$(echo "${REPORT_BODY}" | sed "s/'/\\\\\'/g")' );" 2>/dev/null; then
  log "Update report sent to ${WP_ADMIN_EMAIL}"
else
  warn "Could not send update report email – check WP-Mail-SMTP configuration"
  log "Report saved to: ${UPDATE_LOG}"
fi

# ----------------------------------------------------------
# Done
# ----------------------------------------------------------
step "Update complete"

if [[ "${HEALTH_STATUS}" == "PASS" ]]; then
  log "${GREEN}${BOLD}Update completed successfully. Health check: PASS.${RESET}"
else
  warn "${YELLOW}Update completed but health check status: ${HEALTH_STATUS}. Review the output above.${RESET}"
fi

log "Full update log: ${UPDATE_LOG}"
echo ""
