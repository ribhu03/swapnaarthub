# ============================================================
# Swapna Art Hub – Makefile
# ============================================================
# Usage: make <target>
# Run `make help` to list all targets.

.PHONY: help up down restart logs shell wpcli install backup restore update lint

COMPOSE        = docker compose
COMPOSE_PROD   = docker compose -f docker-compose.yml -f docker-compose.prod.yml
WPCLI          = $(COMPOSE) run --rm wpcli
WP_URL        ?= http://localhost

# Colours
BOLD  = \033[1m
RESET = \033[0m
GREEN = \033[32m
CYAN  = \033[36m

help:
	@echo ""
	@echo "$(BOLD)Swapna Art Hub$(RESET)"
	@echo "$(CYAN)Usage:$(RESET) make [target]"
	@echo ""
	@echo "$(BOLD)Development$(RESET)"
	@echo "  up          Start all containers"
	@echo "  down        Stop and remove containers"
	@echo "  restart     Restart all containers"
	@echo "  logs        Follow container logs"
	@echo "  shell       Open bash shell in wordpress container"
	@echo "  wpcli       Run WP-CLI command (make wpcli CMD='plugin list')"
	@echo ""
	@echo "$(BOLD)Installation$(RESET)"
	@echo "  install     Install WordPress and configure site"
	@echo "  setup-db    Create database and user"
	@echo ""
	@echo "$(BOLD)Production$(RESET)"
	@echo "  prod-up     Start production containers"
	@echo "  prod-down   Stop production containers"
	@echo "  certbot     Obtain/renew TLS certificate"
	@echo ""
	@echo "$(BOLD)Maintenance$(RESET)"
	@echo "  backup      Backup database and uploads"
	@echo "  restore     Restore from backup (BACKUP=path/to/backup.tar.gz)"
	@echo "  update      Update WordPress core, plugins, themes"
	@echo "  lint        Run PHP linting on custom theme and plugin"
	@echo ""

# ----------------------------------------------------------
# Development
# ----------------------------------------------------------
up:
	@cp -n .env.example .env 2>/dev/null && echo "Created .env from .env.example – please review it." || true
	$(COMPOSE) up -d
	@echo "$(GREEN)Site running at $(WP_URL)$(RESET)"

down:
	$(COMPOSE) down

restart:
	$(COMPOSE) restart

logs:
	$(COMPOSE) logs -f

shell:
	$(COMPOSE) exec wordpress bash

wpcli:
	$(WPCLI) $(CMD)

# ----------------------------------------------------------
# Installation
# ----------------------------------------------------------
install:
	@echo "Installing WordPress..."
	$(COMPOSE) up -d mysql
	@sleep 10
	$(COMPOSE) up -d
	@sleep 5
	$(WPCLI) core install \
		--url="$(WP_URL)" \
		--title="Swapna Art Hub" \
		--admin_user="${WP_ADMIN_USER:-admin}" \
		--admin_password="${WP_ADMIN_PASSWORD:-changeme}" \
		--admin_email="${WP_ADMIN_EMAIL:-admin@example.com}" \
		--skip-email
	$(MAKE) install-plugins
	$(MAKE) activate-theme
	$(MAKE) configure-site
	@echo "$(GREEN)WordPress installed!$(RESET)"

install-plugins:
	@echo "Installing required plugins..."
	$(WPCLI) plugin install woocommerce --activate
	$(WPCLI) plugin install woocommerce-gateway-stripe --activate
	$(WPCLI) plugin install redis-cache --activate
	$(WPCLI) plugin install wp-mail-smtp --activate
	$(WPCLI) plugin install rankmath --activate
	$(WPCLI) plugin install redirection --activate
	$(WPCLI) plugin install query-monitor
	$(WPCLI) plugin activate swapnaarthub-core
	$(WPCLI) redis enable

activate-theme:
	$(WPCLI) theme activate swapnaarthub

configure-site:
	@echo "Configuring site settings..."
	$(WPCLI) option update blogname "Swapna Art Hub"
	$(WPCLI) option update blogdescription "Handmade Mandala Art"
	$(WPCLI) option update timezone_string "Europe/Amsterdam"
	$(WPCLI) option update date_format "d F Y"
	$(WPCLI) option update start_of_week 1
	$(WPCLI) option update permalink_structure "/%postname%/"
	$(WPCLI) option update woocommerce_currency EUR
	$(WPCLI) option update woocommerce_currency_pos left
	$(WPCLI) option update woocommerce_price_thousand_sep "."
	$(WPCLI) option update woocommerce_price_decimal_sep ","
	$(WPCLI) option update woocommerce_price_num_decimals 2
	$(WPCLI) option update woocommerce_default_country "NL"
	$(WPCLI) rewrite flush
	@echo "Running site setup script..."
	$(WPCLI) eval-file /scripts/setup-pages.php

# ----------------------------------------------------------
# Production
# ----------------------------------------------------------
prod-up:
	$(COMPOSE_PROD) up -d

prod-down:
	$(COMPOSE_PROD) down

certbot:
	$(COMPOSE_PROD) run --rm certbot certonly \
		--webroot \
		--webroot-path=/var/www/certbot \
		--email ${WP_ADMIN_EMAIL} \
		--agree-tos \
		--no-eff-email \
		-d www.swapnaarthub.com \
		-d swapnaarthub.com
	$(COMPOSE_PROD) exec nginx nginx -s reload

# ----------------------------------------------------------
# Maintenance
# ----------------------------------------------------------
backup:
	./scripts/backup.sh

restore:
	./scripts/restore.sh $(BACKUP)

update:
	$(WPCLI) core update
	$(WPCLI) core update-db
	$(WPCLI) plugin update --all
	$(WPCLI) theme update --all

lint:
	@if command -v php >/dev/null 2>&1; then \
		find themes/swapnaarthub plugins/swapnaarthub-core -name "*.php" -exec php -l {} \; | grep -v "No syntax errors"; \
	else \
		echo "PHP not installed locally – running in container"; \
		$(COMPOSE) exec wordpress sh -c "find /var/www/html/wp-content/themes/swapnaarthub /var/www/html/wp-content/plugins/swapnaarthub-core -name '*.php' -exec php -l {} \; | grep -v 'No syntax errors'"; \
	fi
