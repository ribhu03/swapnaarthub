#!/bin/bash
# ============================================================
# Swapna Art Hub – WordPress Installation Script
# ============================================================
# Usage:
#   ./scripts/install-wordpress.sh
#
# Reads all configuration from .env.
# Must be run after `docker compose up -d`.
#
# What this script does:
#   1. Waits for MySQL to be ready
#   2. Installs WordPress core
#   3. Installs and activates required plugins
#   4. Activates the custom theme
#   5. Enables Redis object cache
#   6. Configures WooCommerce basic settings
#   7. Creates required pages via WP-CLI eval-file
#   8. Sets permalinks, disables wp-cron
#   9. Prints system cron job entries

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
  die ".env file not found at ${ENV_FILE}. Copy .env.example and configure it."
fi
set -a
# shellcheck source=/dev/null
source "${ENV_FILE}"
set +a
log "Loaded environment from ${ENV_FILE}"

# ----------------------------------------------------------
# Validate required variables
# ----------------------------------------------------------
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD must be set in .env}"
: "${MYSQL_DATABASE:?MYSQL_DATABASE must be set in .env}"
: "${WP_ADMIN_USER:?WP_ADMIN_USER must be set in .env}"
: "${WP_ADMIN_PASSWORD:?WP_ADMIN_PASSWORD must be set in .env}"
: "${WP_ADMIN_EMAIL:?WP_ADMIN_EMAIL must be set in .env}"
: "${SITE_URL:?SITE_URL must be set in .env (e.g. http://localhost or https://www.swapnaarthub.com)}"

WP_ENV="${WP_ENV:-development}"
log "Environment: ${WP_ENV}"

# ----------------------------------------------------------
# WP-CLI helper
# ----------------------------------------------------------
cd "${PROJECT_ROOT}"
wpcli() {
  docker compose run --rm wpcli "$@" --allow-root
}

# ----------------------------------------------------------
# Step 1: Wait for MySQL to be ready
# ----------------------------------------------------------
step "Waiting for MySQL"

MAX_ATTEMPTS=60
ATTEMPT=0
log "Waiting for MySQL to accept connections (max ${MAX_ATTEMPTS} attempts)..."

until docker compose exec -T mysql \
    mysqladmin ping -u root -p"${MYSQL_ROOT_PASSWORD}" --silent 2>/dev/null; do
  ATTEMPT=$(( ATTEMPT + 1 ))
  if [[ "${ATTEMPT}" -ge "${MAX_ATTEMPTS}" ]]; then
    die "MySQL did not become ready after ${MAX_ATTEMPTS} attempts. Check container logs: docker compose logs mysql"
  fi
  log "Attempt ${ATTEMPT}/${MAX_ATTEMPTS} – waiting 5s..."
  sleep 5
done

log "MySQL is ready"

# ----------------------------------------------------------
# Step 2: Ensure WordPress container is up
# ----------------------------------------------------------
step "Starting containers"

docker compose up -d mysql redis wordpress nginx \
  || die "Failed to start containers"

log "Waiting for WordPress PHP-FPM to be ready..."
WAIT=0
until docker compose exec -T wordpress php -r "echo 'ok';" 2>/dev/null | grep -q ok; do
  sleep 3
  WAIT=$(( WAIT + 3 ))
  if [[ "${WAIT}" -ge 120 ]]; then
    die "WordPress container did not become ready within 120 seconds"
  fi
done
log "WordPress container is ready"

# ----------------------------------------------------------
# Step 3: Install WordPress core
# ----------------------------------------------------------
step "Installing WordPress core"

# Check if already installed
if wpcli core is-installed 2>/dev/null; then
  log "WordPress is already installed – skipping core install"
else
  wpcli core install \
    --url="${SITE_URL}" \
    --title="Swapna Art Hub" \
    --admin_user="${WP_ADMIN_USER}" \
    --admin_password="${WP_ADMIN_PASSWORD}" \
    --admin_email="${WP_ADMIN_EMAIL}" \
    --skip-email \
    || die "WordPress core install failed"
  log "WordPress core installed"
fi

# ----------------------------------------------------------
# Step 4: Install and activate plugins
# ----------------------------------------------------------
step "Installing plugins"

install_plugin() {
  local SLUG="$1"
  local FLAGS="${2:-}"
  log "Installing plugin: ${SLUG}"
  # shellcheck disable=SC2086
  wpcli plugin install "${SLUG}" --activate ${FLAGS} \
    || warn "Plugin installation failed for '${SLUG}' – continuing"
}

install_plugin "woocommerce"
install_plugin "woocommerce-gateway-stripe"
install_plugin "redis-cache"
install_plugin "wp-mail-smtp"
install_plugin "seo-by-rank-math"
install_plugin "redirection"

# query-monitor: dev only
if [[ "${WP_ENV}" != "production" ]]; then
  log "Installing query-monitor (dev only)"
  wpcli plugin install query-monitor --activate \
    || warn "query-monitor install failed – continuing"
else
  log "Skipping query-monitor (WP_ENV=production)"
fi

# Custom plugin (bundled in repo)
log "Activating custom plugin: swapnaarthub-core"
wpcli plugin activate swapnaarthub-core \
  || warn "swapnaarthub-core activation failed – is the plugin present in plugins/?"

log "All plugins processed"

# ----------------------------------------------------------
# Step 5: Activate theme
# ----------------------------------------------------------
step "Activating theme"

wpcli theme activate swapnaarthub \
  || die "Failed to activate theme 'swapnaarthub'. Ensure themes/swapnaarthub exists."

log "Theme 'swapnaarthub' activated"

# ----------------------------------------------------------
# Step 6: Enable Redis cache
# ----------------------------------------------------------
step "Enabling Redis object cache"

wpcli redis enable \
  || warn "Redis cache enable failed – site will work without it"

log "Redis object cache enabled"

# ----------------------------------------------------------
# Step 7: Configure WooCommerce settings
# ----------------------------------------------------------
step "Configuring WooCommerce"

WC_OPTIONS=(
  "woocommerce_currency EUR"
  "woocommerce_currency_pos left"
  "woocommerce_price_thousand_sep ."
  "woocommerce_price_decimal_sep ,"
  "woocommerce_price_num_decimals 2"
  "woocommerce_default_country NL"
  "woocommerce_calc_taxes yes"
  "woocommerce_ship_to_countries specific"
  "woocommerce_weight_unit kg"
  "woocommerce_dimension_unit cm"
  "woocommerce_enable_reviews yes"
  "woocommerce_review_rating_required yes"
  "blogname Swapna Art Hub"
  "blogdescription Handmade Mandala Art"
  "timezone_string Europe/Amsterdam"
  "date_format d F Y"
  "time_format H:i"
  "start_of_week 1"
)

for OPT in "${WC_OPTIONS[@]}"; do
  KEY="${OPT%% *}"
  VALUE="${OPT#* }"
  wpcli option update "${KEY}" "${VALUE}" \
    || warn "Failed to set option ${KEY}"
done

log "WooCommerce settings configured"

# ----------------------------------------------------------
# Step 8: Create required pages
# ----------------------------------------------------------
step "Creating pages"

if [[ -f "${SCRIPT_DIR}/setup-pages.php" ]]; then
  wpcli eval-file /scripts/setup-pages.php \
    || warn "setup-pages.php eval failed – pages may need manual creation"
  log "Pages setup complete"
else
  warn "setup-pages.php not found at ${SCRIPT_DIR}/setup-pages.php – skipping page creation"
fi

# ----------------------------------------------------------
# Step 9: Permalink structure
# ----------------------------------------------------------
step "Setting permalink structure"

wpcli option update permalink_structure "/%postname%/" \
  || warn "Failed to set permalink structure"

wpcli rewrite flush \
  || warn "Failed to flush rewrite rules"

log "Permalink structure set to /%postname%/"

# ----------------------------------------------------------
# Step 10: Disable WordPress cron (use system cron)
# ----------------------------------------------------------
step "Disabling WordPress built-in cron"

# Add DISABLE_WP_CRON to wp-config if not already there
# WP_CLI can set a constant via wp config set
wpcli config set DISABLE_WP_CRON true --raw --type=constant 2>/dev/null \
  || warn "Could not set DISABLE_WP_CRON – set it manually in wp-config.php or wp-config-extra.php"

log "WordPress built-in cron disabled"

# ----------------------------------------------------------
# Step 11: Print system cron job entries
# ----------------------------------------------------------
step "System cron job entries"

echo ""
echo -e "${YELLOW}Add the following cron jobs to your system (crontab -e):${RESET}"
echo ""
echo "# WordPress WP-Cron replacement – runs every 5 minutes"
echo "*/5 * * * * cd ${PROJECT_ROOT} && docker compose run --rm wpcli cron event run --due-now --allow-root >> /var/log/sah-wpcron.log 2>&1"
echo ""
echo "# Daily backup at 2:00 AM"
echo "0 2 * * * ${SCRIPT_DIR}/backup.sh >> /var/log/sah-backup.log 2>&1"
echo ""
echo "# Weekly update check on Sundays at 3:00 AM (review output before applying)"
echo "0 3 * * 0 cd ${PROJECT_ROOT} && docker compose run --rm wpcli core check-update --allow-root >> /var/log/sah-updates.log 2>&1"
echo ""
echo "# Monthly database optimisation on 1st of month at 4:00 AM"
echo "0 4 1 * * ${SCRIPT_DIR}/mysql-optimize.sh >> /var/log/sah-mysql.log 2>&1"
echo ""

# ----------------------------------------------------------
# Done
# ----------------------------------------------------------
step "Installation complete"
log "${GREEN}${BOLD}WordPress is installed and configured!${RESET}"
log "Site URL:   ${SITE_URL}"
log "Admin URL:  ${SITE_URL}/wp-admin"
log "Admin user: ${WP_ADMIN_USER}"
echo ""
