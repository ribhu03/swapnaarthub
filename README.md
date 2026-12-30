# Swapna Art Hub

Production-ready WordPress + WooCommerce website for **Swapna Art Hub**, a handmade mandala art business.

Replaces the existing Wix site at [swapnaarthub.com](https://www.swapnaarthub.com).

---

## Quick start

```bash
# 1. Clone the repo
git clone https://github.com/your-org/swapnaarthub.git
cd swapnaarthub

# 2. Configure environment
cp .env.example .env
# Edit .env with your credentials (see docs/INSTALLATION.md)

# 3. Start containers
make up

# 4. Install WordPress + plugins + theme
make install

# 5. Open the site
open http://localhost         # Public site
open http://localhost/wp-admin  # Admin dashboard
```

---

## Architecture

| Layer | Technology | Version |
|-------|-----------|---------|
| CMS | WordPress | 6.7 |
| Commerce | WooCommerce | 9.4+ |
| Runtime | PHP-FPM | 8.3 |
| Database | MySQL | 8.0.40 |
| Cache | Redis | 7.4 |
| Web server | Nginx | 1.27.3 |
| Containers | Docker Compose | v2 |
| Payments | Stripe (WooCommerce Stripe) | — |
| CDN / DNS | Cloudflare | — |

**Custom theme:** `themes/swapnaarthub/` – Presentation only. Artistic design with warm neutral palette and elegant typography.

**Custom plugin:** `plugins/swapnaarthub-core/` – All business logic: artwork management, sold status, gallery, inventory, SEO, URL redirects.

---

## Project structure

```
swapnaarthub/
├── .env.example                    # Environment variable template
├── docker-compose.yml              # Development stack
├── docker-compose.prod.yml         # Production overrides (HTTPS, no dev ports)
├── Makefile                        # Developer shortcuts
│
├── nginx/
│   ├── nginx.conf                  # Main Nginx config
│   └── conf.d/
│       ├── default.conf            # Dev: HTTP only
│       └── default-prod.conf       # Prod: HTTPS + Cloudflare real-IP
│
├── wordpress/
│   └── wp-config-extra.php         # Env-var driven WP config (secrets-free)
│
├── themes/swapnaarthub/            # Custom WordPress theme
│   ├── style.css                   # Theme declaration + base CSS
│   ├── functions.php               # Theme bootstrap
│   ├── front-page.php              # Homepage
│   ├── header.php / footer.php
│   ├── inc/                        # Theme includes
│   ├── templates/                  # Page templates (Gallery, About, Contact…)
│   ├── woocommerce/               # WooCommerce template overrides
│   └── assets/css/ assets/js/     # Compiled assets
│
├── plugins/swapnaarthub-core/      # Custom plugin – all business logic
│   ├── swapnaarthub-core.php       # Plugin entry point
│   └── includes/
│       ├── class-artwork-manager.php   # CRUD for artworks
│       ├── class-artwork-admin.php     # Admin UI (list table + forms)
│       ├── class-inventory.php         # Stock management
│       ├── class-sold-status.php       # Sold badge + shop exclusion
│       ├── class-gallery.php           # [sah_gallery] shortcode
│       ├── class-seo.php               # Structured data + OG tags
│       ├── class-redirects.php         # Wix → WordPress URL migration
│       └── class-email.php             # Custom notifications
│
├── scripts/
│   ├── backup.sh                   # Database + uploads backup
│   ├── restore.sh                  # Restore from backup
│   ├── install-wordpress.sh        # Automated first-time setup
│   ├── update-wordpress.sh         # Safe update procedure
│   ├── health-check.sh             # Container + site health checks
│   ├── setup-pages.php             # WP-CLI: create all required pages
│   └── mysql-init/                 # MySQL initialization SQL
│
└── docs/
    ├── INSTALLATION.md             # Server setup + deployment guide
    ├── ADMIN-GUIDE.md              # Non-technical artist guide
    ├── DEPLOYMENT.md               # Production deployment checklist
    ├── MAINTENANCE.md              # Ongoing maintenance guide
    └── URL-MIGRATION.md            # Wix → WordPress URL mapping
```

---

## Make targets

```bash
make up           # Start dev containers
make down         # Stop containers
make restart      # Restart all containers
make logs         # Follow logs
make shell        # Bash shell in WordPress container
make install      # First-time WordPress install
make backup       # Backup DB + uploads
make restore      # Restore from backup (BACKUP=path/to/file.tar.gz)
make update       # Update WP core + plugins
make lint         # PHP syntax check on custom code
make prod-up      # Start production stack
make certbot      # Obtain/renew TLS certificate
```

---

## Key workflows

### Add new artwork
1. WordPress admin → **Artwork → Add Artwork**
2. Fill in title, description, price, upload photos
3. Set quantity (usually 1 for originals)
4. Click **Publish**

### Mark artwork as sold (offline sale)
1. WordPress admin → **Artwork → All Artwork**
2. Find the artwork → click **Mark as Sold**
3. Artwork is automatically:
   - Removed from the shop
   - Kept in the gallery with a SOLD badge
   - Stock set to zero

### Process online order
WooCommerce handles this automatically. When payment is confirmed:
- Stock decrements
- Artwork removed from shop if stock reaches zero
- Order confirmation sent to buyer and admin

---

## Security notes

- MySQL is **never** exposed publicly (internal Docker network only)
- All secrets in `.env` (never committed to git)
- WordPress file editor disabled
- Input sanitised, output escaped throughout custom code
- Nonces on all forms and AJAX
- Cloudflare Full (Strict) TLS – no Flexible mode
- File upload validation (MIME + extension)

---

## Documentation

| Document | Audience |
|----------|----------|
| [docs/INSTALLATION.md](docs/INSTALLATION.md) | Developer deploying for the first time |
| [docs/ADMIN-GUIDE.md](docs/ADMIN-GUIDE.md) | Artist managing daily operations |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | DevOps / production checklist |
| [docs/MAINTENANCE.md](docs/MAINTENANCE.md) | Ongoing maintenance tasks |
| [docs/URL-MIGRATION.md](docs/URL-MIGRATION.md) | Wix → WordPress URL migration |

---

## License

Business source – not for redistribution.
