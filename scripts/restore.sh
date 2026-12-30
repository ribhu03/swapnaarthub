#!/bin/bash
# ============================================================
# Swapna Art Hub – Restore Script
# ============================================================
# Usage:
#   ./scripts/restore.sh <backup_file.tar.gz> [--yes]
#
# Arguments:
#   <backup_file.tar.gz>  Path to the backup archive to restore
#   --yes                 Skip confirmation prompt
#
# Environment variables (from .env):
#   MYSQL_ROOT_PASSWORD   – MySQL root password
#   MYSQL_DATABASE        – Target database name
#
# ⚠️  WARNING: This will OVERWRITE the current database and uploads!

set -euo pipefail

# ----------------------------------------------------------
# Colours
# ----------------------------------------------------------
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RESET='\033[0m'

# ----------------------------------------------------------
# Logging helpers
# ----------------------------------------------------------
log()  { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${GREEN}[INFO]${RESET}  $*"; }
warn() { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${YELLOW}[WARN]${RESET}  $*"; }
err()  { echo -e "$(date '+%Y-%m-%d %H:%M:%S') ${RED}[ERROR]${RESET} $*" >&2; }
die()  { err "$*"; exit 1; }

# ----------------------------------------------------------
# Script directory / project root
# ----------------------------------------------------------
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

# ----------------------------------------------------------
# Parse arguments
# ----------------------------------------------------------
BACKUP_FILE="${1:-}"
YES_FLAG=false

for arg in "$@"; do
  [[ "${arg}" == "--yes" ]] && YES_FLAG=true
done

if [[ -z "${BACKUP_FILE}" ]]; then
  err "No backup file specified."
  echo "Usage: $0 <backup_file.tar.gz> [--yes]"
  exit 1
fi

# ----------------------------------------------------------
# Validate backup file
# ----------------------------------------------------------
if [[ ! -f "${BACKUP_FILE}" ]]; then
  die "Backup file not found: ${BACKUP_FILE}"
fi

if [[ "${BACKUP_FILE}" != *.tar.gz ]]; then
  die "Backup file must be a .tar.gz archive: ${BACKUP_FILE}"
fi

BACKUP_SIZE="$(du -sh "${BACKUP_FILE}" | cut -f1)"
log "Backup file: ${BACKUP_FILE} (${BACKUP_SIZE})"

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

# ----------------------------------------------------------
# Validate required env vars
# ----------------------------------------------------------
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD must be set in .env}"
: "${MYSQL_DATABASE:?MYSQL_DATABASE must be set in .env}"

# ----------------------------------------------------------
# Confirmation
# ----------------------------------------------------------
if [[ "${YES_FLAG}" == false ]]; then
  echo ""
  echo -e "${RED}⚠️  WARNING: This will OVERWRITE the database '${MYSQL_DATABASE}' and all uploads!${RESET}"
  echo -e "${YELLOW}Backup file: ${BACKUP_FILE}${RESET}"
  echo ""
  read -r -p "Type 'yes' to confirm restore: " CONFIRM
  if [[ "${CONFIRM}" != "yes" ]]; then
    log "Restore cancelled."
    exit 0
  fi
fi

# ----------------------------------------------------------
# Working directory – cleaned up on exit
# ----------------------------------------------------------
WORK_DIR="$(mktemp -d)"
cleanup() {
  log "Cleaning up temporary files..."
  rm -rf "${WORK_DIR}"
}
trap cleanup EXIT

# ----------------------------------------------------------
# Step 1: Extract backup archive
# ----------------------------------------------------------
log "Extracting backup archive..."
tar -xzf "${BACKUP_FILE}" -C "${WORK_DIR}" \
  || die "Failed to extract backup archive"

# Verify expected contents
if [[ ! -f "${WORK_DIR}/db_backup.sql.gz" ]]; then
  die "Archive missing db_backup.sql.gz – invalid backup format"
fi
if [[ ! -d "${WORK_DIR}/uploads" ]]; then
  die "Archive missing uploads/ directory – invalid backup format"
fi

log "Archive extracted successfully"

# ----------------------------------------------------------
# Step 2: Stop WordPress and Nginx during restore
# ----------------------------------------------------------
log "Stopping wordpress and nginx containers..."
cd "${PROJECT_ROOT}"
docker compose stop wordpress nginx \
  || die "Failed to stop containers"
log "WordPress and Nginx containers stopped"

# ----------------------------------------------------------
# Step 3: Restore database
# ----------------------------------------------------------
log "Restoring database '${MYSQL_DATABASE}'..."

# Decompress SQL dump
gunzip -k "${WORK_DIR}/db_backup.sql.gz"

# Drop and recreate the database to ensure a clean restore
docker compose exec -T mysql mysql \
  -u root \
  -p"${MYSQL_ROOT_PASSWORD}" \
  -e "DROP DATABASE IF EXISTS \`${MYSQL_DATABASE}\`; CREATE DATABASE \`${MYSQL_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" \
  || die "Failed to recreate database"

# Restore from SQL dump
docker compose exec -T mysql mysql \
  -u root \
  -p"${MYSQL_ROOT_PASSWORD}" \
  "${MYSQL_DATABASE}" \
  < "${WORK_DIR}/db_backup.sql" \
  || die "Database restore failed"

log "Database restored successfully"

# ----------------------------------------------------------
# Step 4: Restore uploads
# ----------------------------------------------------------
log "Restoring WordPress uploads..."

# Remove existing uploads content inside the container
docker compose run --rm \
  -v wp_uploads:/var/www/html/wp-content/uploads \
  wordpress \
  sh -c "rm -rf /var/www/html/wp-content/uploads/*" \
  || warn "Could not clear existing uploads (continuing anyway)"

# Copy restored uploads into the volume
docker compose cp \
  "${WORK_DIR}/uploads" \
  wordpress:/var/www/html/wp-content/ \
  || die "Failed to restore uploads"

log "Uploads restored successfully"

# ----------------------------------------------------------
# Step 5: Restart containers
# ----------------------------------------------------------
log "Restarting containers..."
docker compose start wordpress nginx \
  || die "Failed to restart containers"

# Wait for WordPress to become healthy
log "Waiting for WordPress container to be ready..."
WAIT=0
until docker compose exec -T wordpress php -r "echo 'ok';" 2>/dev/null | grep -q ok; do
  sleep 3
  WAIT=$(( WAIT + 3 ))
  if [[ "${WAIT}" -ge 60 ]]; then
    die "WordPress container did not become ready within 60 seconds"
  fi
done
log "WordPress container is ready"

# ----------------------------------------------------------
# Step 6: Flush WordPress caches
# ----------------------------------------------------------
log "Flushing WordPress caches..."

docker compose run --rm wpcli cache flush --allow-root \
  || warn "Cache flush failed (non-fatal)"

docker compose run --rm wpcli rewrite flush --allow-root \
  || warn "Rewrite flush failed (non-fatal)"

docker compose run --rm wpcli option delete wc_transients --allow-root 2>/dev/null \
  || true

docker compose run --rm wpcli redis disable --allow-root 2>/dev/null || true
docker compose run --rm wpcli redis enable --allow-root 2>/dev/null \
  || warn "Redis cache re-enable failed (non-fatal)"

log "Caches flushed"

# ----------------------------------------------------------
# Step 7: Health check
# ----------------------------------------------------------
log "Running health check..."
if [[ -x "${SCRIPT_DIR}/health-check.sh" ]]; then
  "${SCRIPT_DIR}/health-check.sh" \
    || warn "Health check reported issues – review output above"
else
  warn "health-check.sh not found or not executable – skipping"
fi

# ----------------------------------------------------------
# Done
# ----------------------------------------------------------
log "${GREEN}Restore complete from: ${BACKUP_FILE}${RESET}"
