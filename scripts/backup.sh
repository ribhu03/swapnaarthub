#!/bin/bash
# ============================================================
# Swapna Art Hub – Backup Script
# ============================================================
# Usage:
#   ./scripts/backup.sh
#
# Environment variables (from .env):
#   MYSQL_ROOT_PASSWORD   – MySQL root password
#   MYSQL_DATABASE        – Database name to back up
#   BACKUP_DIR            – Local directory for backups (default: ./backups)
#   BACKUP_RETENTION_DAYS – Number of backups to keep (default: 30)
#   BACKUP_S3_BUCKET      – Optional: S3 bucket name (e.g. s3://my-bucket/sah-backups)
#
# Outputs a timestamped .tar.gz in BACKUP_DIR.
# Exits non-zero on any failure.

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
# Script directory (project root is one level up)
# ----------------------------------------------------------
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

# ----------------------------------------------------------
# Load environment variables
# ----------------------------------------------------------
ENV_FILE="${PROJECT_ROOT}/.env"
if [[ ! -f "${ENV_FILE}" ]]; then
  die ".env file not found at ${ENV_FILE}. Copy .env.example and configure it."
fi
set -a
# shellcheck source=/dev/null
source "${ENV_FILE}"
set +a
log "Loaded environment from ${ENV_FILE}"

# ----------------------------------------------------------
# Defaults
# ----------------------------------------------------------
BACKUP_DIR="${BACKUP_DIR:-${PROJECT_ROOT}/backups}"
BACKUP_RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-30}"
TIMESTAMP="$(date '+%Y-%m-%d_%H-%M-%S')"
WORK_DIR="$(mktemp -d)"
BACKUP_NAME="backup_${TIMESTAMP}"
BACKUP_FILE="${BACKUP_DIR}/${BACKUP_NAME}.tar.gz"

# ----------------------------------------------------------
# Validate required env vars
# ----------------------------------------------------------
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD must be set in .env}"
: "${MYSQL_DATABASE:?MYSQL_DATABASE must be set in .env}"

# ----------------------------------------------------------
# Ensure backup directory exists
# ----------------------------------------------------------
mkdir -p "${BACKUP_DIR}"
log "Backup directory: ${BACKUP_DIR}"

# ----------------------------------------------------------
# Clean up working directory on exit
# ----------------------------------------------------------
cleanup() {
  log "Cleaning up temporary files..."
  rm -rf "${WORK_DIR}"
}
trap cleanup EXIT

# ----------------------------------------------------------
# Step 1: Dump MySQL database
# ----------------------------------------------------------
log "Starting MySQL dump of database '${MYSQL_DATABASE}'..."

cd "${PROJECT_ROOT}"

docker compose exec -T mysql mysqldump \
  -u root \
  -p"${MYSQL_ROOT_PASSWORD}" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  "${MYSQL_DATABASE}" \
  > "${WORK_DIR}/db_backup.sql" \
  || die "MySQL dump failed. Is the mysql container running?"

DB_SIZE="$(du -sh "${WORK_DIR}/db_backup.sql" | cut -f1)"
log "Database dump complete (${DB_SIZE})"

# Compress the SQL file
gzip -9 "${WORK_DIR}/db_backup.sql"
log "Database dump compressed"

# ----------------------------------------------------------
# Step 2: Backup WordPress uploads volume
# ----------------------------------------------------------
log "Backing up WordPress uploads volume..."

# docker compose cp copies from the wordpress container's uploads path
docker compose cp \
  wordpress:/var/www/html/wp-content/uploads \
  "${WORK_DIR}/uploads" \
  || die "Failed to copy uploads from WordPress container. Is the wordpress container running?"

UPLOADS_SIZE="$(du -sh "${WORK_DIR}/uploads" | cut -f1)"
log "Uploads backup complete (${UPLOADS_SIZE})"

# ----------------------------------------------------------
# Step 3: Create timestamped tarball
# ----------------------------------------------------------
log "Creating archive ${BACKUP_FILE}..."

tar -czf "${BACKUP_FILE}" \
  -C "${WORK_DIR}" \
  db_backup.sql.gz \
  uploads \
  || die "Failed to create tarball"

ARCHIVE_SIZE="$(du -sh "${BACKUP_FILE}" | cut -f1)"
log "Archive created: ${BACKUP_FILE} (${ARCHIVE_SIZE})"

# ----------------------------------------------------------
# Step 4: Rotate old backups
# ----------------------------------------------------------
log "Rotating backups – keeping last ${BACKUP_RETENTION_DAYS}..."

BACKUP_COUNT="$(find "${BACKUP_DIR}" -maxdepth 1 -name 'backup_*.tar.gz' | wc -l | tr -d ' ')"
log "Current backup count: ${BACKUP_COUNT}"

if [[ "${BACKUP_COUNT}" -gt "${BACKUP_RETENTION_DAYS}" ]]; then
  EXCESS=$(( BACKUP_COUNT - BACKUP_RETENTION_DAYS ))
  log "Removing ${EXCESS} old backup(s)..."
  # Sort by name (timestamp-based names are lexicographically sortable), remove oldest
  find "${BACKUP_DIR}" -maxdepth 1 -name 'backup_*.tar.gz' \
    | sort \
    | head -n "${EXCESS}" \
    | xargs rm -f
  log "Rotation complete"
else
  log "No rotation needed"
fi

# ----------------------------------------------------------
# Step 5: Upload to S3 (optional)
# ----------------------------------------------------------
if [[ -n "${BACKUP_S3_BUCKET:-}" ]]; then
  log "Uploading backup to S3: ${BACKUP_S3_BUCKET}..."

  if command -v aws &>/dev/null; then
    aws s3 cp "${BACKUP_FILE}" "${BACKUP_S3_BUCKET}/${BACKUP_NAME}.tar.gz" \
      || die "S3 upload via aws CLI failed"
    log "S3 upload successful (aws CLI)"
  elif command -v curl &>/dev/null; then
    # Fallback: S3-compatible upload via pre-signed URL or using curl with AWS Signature v4
    # This requires AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, and AWS_DEFAULT_REGION in env
    : "${AWS_ACCESS_KEY_ID:?AWS_ACCESS_KEY_ID required for curl S3 upload}"
    : "${AWS_SECRET_ACCESS_KEY:?AWS_SECRET_ACCESS_KEY required for curl S3 upload}"
    : "${AWS_DEFAULT_REGION:?AWS_DEFAULT_REGION required for curl S3 upload}"

    BUCKET_NAME="$(echo "${BACKUP_S3_BUCKET}" | sed 's|s3://||' | cut -d'/' -f1)"
    S3_PATH="$(echo "${BACKUP_S3_BUCKET}" | sed 's|s3://[^/]*/||')/${BACKUP_NAME}.tar.gz"
    DATE_VALUE="$(date -u '+%a, %d %b %Y %H:%M:%S +0000')"
    CONTENT_TYPE="application/gzip"
    CONTENT_MD5="$(openssl md5 -binary "${BACKUP_FILE}" | base64)"
    STRING_TO_SIGN="PUT\n${CONTENT_MD5}\n${CONTENT_TYPE}\n${DATE_VALUE}\n/${BUCKET_NAME}/${S3_PATH}"
    SIGNATURE="$(echo -en "${STRING_TO_SIGN}" | openssl sha1 -hmac "${AWS_SECRET_ACCESS_KEY}" -binary | base64)"

    curl --fail -X PUT \
      -H "Host: ${BUCKET_NAME}.s3.amazonaws.com" \
      -H "Date: ${DATE_VALUE}" \
      -H "Content-Type: ${CONTENT_TYPE}" \
      -H "Content-MD5: ${CONTENT_MD5}" \
      -H "Authorization: AWS ${AWS_ACCESS_KEY_ID}:${SIGNATURE}" \
      --data-binary "@${BACKUP_FILE}" \
      "https://${BUCKET_NAME}.s3.amazonaws.com/${S3_PATH}" \
      || die "S3 upload via curl failed"
    log "S3 upload successful (curl)"
  else
    warn "BACKUP_S3_BUCKET is set but neither 'aws' CLI nor 'curl' is available. Skipping S3 upload."
  fi
else
  log "BACKUP_S3_BUCKET not set – skipping S3 upload"
fi

# ----------------------------------------------------------
# Done
# ----------------------------------------------------------
log "${GREEN}Backup complete: ${BACKUP_FILE}${RESET}"
