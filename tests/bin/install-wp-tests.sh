#!/usr/bin/env bash
# ============================================================
# Install WordPress test suite for PHPUnit integration tests.
# Run this inside the WordPress container:
#   docker compose exec wordpress bash /scripts/install-wp-tests.sh
# ============================================================

set -euo pipefail

DB_NAME="${1:-wordpress_test}"
DB_USER="${2:-$WORDPRESS_DB_USER}"
DB_PASS="${3:-$WORDPRESS_DB_PASSWORD}"
DB_HOST="${4:-$WORDPRESS_DB_HOST}"
WP_VERSION="${5:-latest}"

WP_TESTS_DIR="${WP_TESTS_DIR:-/tmp/wordpress-tests-lib}"
WP_CORE_DIR="${WP_CORE_DIR:-/tmp/wordpress}"

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RESET='\033[0m'

log() { echo -e "${GREEN}[$(date '+%H:%M:%S')]${RESET} $*"; }
warn() { echo -e "${YELLOW}[WARN]${RESET} $*"; }

# Resolve WP version
if [ "$WP_VERSION" = "latest" ]; then
    WP_VERSION=$(curl -s "https://api.wordpress.org/core/version-check/1.7/" | grep -oP '"current":"\K[^"]+' | head -1)
    log "Latest WordPress: $WP_VERSION"
fi

# Download WordPress test lib
if [ ! -d "$WP_TESTS_DIR/includes" ]; then
    log "Downloading WordPress test suite..."
    mkdir -p "$WP_TESTS_DIR"
    svn export --quiet \
        "https://develop.svn.wordpress.org/tags/${WP_VERSION}/tests/phpunit/includes/" \
        "$WP_TESTS_DIR/includes"
    svn export --quiet \
        "https://develop.svn.wordpress.org/tags/${WP_VERSION}/tests/phpunit/data/" \
        "$WP_TESTS_DIR/data"
fi

# Download WP core (for test bootstrap)
if [ ! -d "$WP_CORE_DIR/wp-includes" ]; then
    log "Downloading WordPress core..."
    mkdir -p "$WP_CORE_DIR"
    curl -sL "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" | tar -xz -C /tmp/
    mv /tmp/wordpress/* "$WP_CORE_DIR/"
fi

# Create test database
log "Creating test database: $DB_NAME"
mysql -u"$DB_USER" -p"$DB_PASS" -h"${DB_HOST%%:*}" \
    -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Generate wp-tests-config.php
log "Writing wp-tests-config.php..."
cat > "$WP_TESTS_DIR/wp-tests-config.php" <<PHP
<?php
define( 'ABSPATH',       '${WP_CORE_DIR}/' );
define( 'DB_HOST',       '${DB_HOST}' );
define( 'DB_NAME',       '${DB_NAME}' );
define( 'DB_USER',       '${DB_USER}' );
define( 'DB_PASSWORD',   '${DB_PASS}' );
define( 'DB_CHARSET',    'utf8mb4' );
define( 'DB_COLLATE',    '' );
\$table_prefix = 'wptests_';
define( 'WP_DEBUG', true );
define( 'WP_TESTS_DOMAIN',        'localhost' );
define( 'WP_TESTS_EMAIL',         'admin@localhost' );
define( 'WP_TESTS_TITLE',         'Swapna Art Hub Tests' );
define( 'WP_PHP_BINARY',          'php' );
define( 'WPLANG',                 '' );
PHP

log "Done! Test environment ready at $WP_TESTS_DIR"
warn "Set WP_TESTS_DIR=$WP_TESTS_DIR in your environment before running phpunit."
