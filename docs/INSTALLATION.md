# Swapna Art Hub – Installation Guide

This guide walks you through setting up Swapna Art Hub from scratch on a fresh Ubuntu 22.04 VPS or on a local development machine.

---

## Prerequisites

| Requirement | Minimum |
|-------------|---------|
| OS | Ubuntu 22.04 LTS (VPS) or macOS/Windows with Docker Desktop |
| RAM | 2 GB (4 GB recommended) |
| Disk | 20 GB SSD |
| Docker Engine | 24+ |
| Docker Compose | v2 (included with Docker Engine 24+) |
| Domain | Pointed to server IP (production only) |
| Git | Any recent version |

---

## Step 1: Server Preparation (Ubuntu VPS)

> Skip this step if running locally with Docker Desktop.

### 1.1 Install Docker Engine on Ubuntu

```bash
# Remove old versions
sudo apt-get remove docker docker-engine docker.io containerd runc 2>/dev/null || true

# Install prerequisites
sudo apt-get update
sudo apt-get install -y ca-certificates curl gnupg lsb-release

# Add Docker's official GPG key
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg \
  | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg

# Add Docker repository
echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] \
  https://download.docker.com/linux/ubuntu \
  $(lsb_release -cs) stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

# Install Docker Engine and Compose plugin
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

# Verify
docker --version
docker compose version
```

### 1.2 Configure UFW Firewall

```bash
# Allow SSH, HTTP, and HTTPS
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw --force enable
sudo ufw status
```

### 1.3 Create a Non-Root User with Docker Access

```bash
# Create a user (replace 'swapna' with your preferred username)
sudo adduser swapna
sudo usermod -aG sudo swapna
sudo usermod -aG docker swapna

# Switch to the new user
su - swapna

# Verify Docker access (should run without sudo)
docker ps
```

### 1.4 Harden SSH

```bash
sudo nano /etc/ssh/sshd_config
```

Set or verify these values:

```
PermitRootLogin no
PasswordAuthentication no
PubkeyAuthentication yes
```

```bash
# Restart SSH (do NOT close your current session yet)
sudo systemctl restart sshd

# Verify you can still connect in a NEW terminal before closing the old one
```

---

## Step 2: Clone Repository

```bash
# Clone the project
git clone https://github.com/your-org/swapnaarthub.git
cd swapnaarthub
```

---

## Step 3: Configure Environment

### 3.1 Create .env from the example

```bash
cp .env.example .env
nano .env
```

### 3.2 Generate WordPress secret keys

Visit: https://api.wordpress.org/secret-key/1.1/salt/

Copy the output and paste the values into the corresponding `WORDPRESS_*_KEY` and `WORDPRESS_*_SALT` fields in `.env`.

### 3.3 Key variables to configure

| Variable | Description | Example |
|----------|-------------|---------|
| `MYSQL_ROOT_PASSWORD` | MySQL root password | `s3cur3R00tP@ss` |
| `MYSQL_DATABASE` | Database name | `swapnaarthub` |
| `MYSQL_USER` | Database username | `wp_swapna` |
| `MYSQL_PASSWORD` | Database user password | `dbP@ssw0rd` |
| `REDIS_PASSWORD` | Redis password | `red1sP@ss` |
| `SITE_URL` | Full site URL | `https://www.swapnaarthub.com` |
| `WP_ADMIN_USER` | Admin username | `admin` |
| `WP_ADMIN_PASSWORD` | Admin password (strong!) | `Adm1nP@ssw0rd!` |
| `WP_ADMIN_EMAIL` | Admin email address | `swapna@swapnaarthub.com` |
| `WP_ENV` | Environment | `production` |
| `STRIPE_TEST_MODE` | Use Stripe test keys? | `false` |
| `STRIPE_SECRET_KEY` | Stripe secret key | `sk_live_...` |
| `STRIPE_PUBLISHABLE_KEY` | Stripe publishable key | `pk_live_...` |
| `SMTP_HOST` | SMTP server hostname | `smtp.gmail.com` |
| `SMTP_PORT` | SMTP port | `587` |
| `SMTP_USER` | SMTP username / email | `swapna@gmail.com` |
| `SMTP_PASSWORD` | SMTP password / app password | `smtp_app_pass` |

### 3.4 Set WP_ENV=production for live sites

```bash
# In .env:
WP_ENV=production
```

> ⚠️ **Never commit .env to git.** It contains secrets.

---

## Step 4: Start Development (Local)

```bash
# Start all containers
make up

# Install WordPress, plugins, and configure the site
make install

# Visit the site
open http://localhost

# Visit the admin dashboard
open http://localhost/wp-admin
```

Default admin credentials are what you set in `.env` (`WP_ADMIN_USER` / `WP_ADMIN_PASSWORD`).

---

## Step 5: Production Deployment

### 5.1 First start (without SSL)

```bash
# Start production containers (no SSL yet)
make prod-up

# Allow HTTP traffic first so Let's Encrypt can verify the domain
# Make sure your domain's A record points to this server's IP
```

### 5.2 Obtain a TLS certificate

```bash
# Your domain must resolve to this server before running this
make certbot
```

This uses Let's Encrypt / Certbot to issue a certificate for `www.swapnaarthub.com` and `swapnaarthub.com`.

### 5.3 Restart with SSL

```bash
make prod-up
```

Nginx will now serve HTTPS traffic with the new certificate.

### 5.4 Install WordPress on production

```bash
make install
```

> ⚠️ Only run `make install` once. Running it again on an existing installation will attempt a reinstall and may overwrite data.

---

## Step 6: Cloudflare Configuration

Cloudflare is used as a CDN and DNS provider in front of the VPS.

### 6.1 DNS Records

In the Cloudflare dashboard for `swapnaarthub.com`:

| Type | Name | Value | Proxied |
|------|------|-------|---------|
| A | `@` | `YOUR_VPS_IP` | Yes (orange cloud) |
| A | `www` | `YOUR_VPS_IP` | Yes (orange cloud) |

### 6.2 SSL/TLS Mode

Go to **SSL/TLS → Overview** and set mode to **Full (strict)**.

> ⚠️ Do NOT use "Flexible" – this would allow an unencrypted connection between Cloudflare and your server.

### 6.3 Performance Settings

- **Speed → Optimization → Content Optimization**: Enable **Auto Minify** (JavaScript, CSS, HTML)
- **Speed → Optimization**: Enable **Brotli** compression

### 6.4 Page Rules for WooCommerce

Go to **Rules → Page Rules** and create these rules (order matters):

| URL Pattern | Setting |
|-------------|---------|
| `www.swapnaarthub.com/cart*` | Cache Level: Bypass |
| `www.swapnaarthub.com/checkout*` | Cache Level: Bypass |
| `www.swapnaarthub.com/my-account*` | Cache Level: Bypass |
| `www.swapnaarthub.com/wp-admin*` | Cache Level: Bypass |
| `www.swapnaarthub.com/wp-login.php` | Cache Level: Bypass |

### 6.5 Enable HSTS

Go to **SSL/TLS → Edge Certificates** and enable **HTTP Strict Transport Security (HSTS)** with:
- Max age: 6 months
- Include subdomains: Yes
- Preload: Yes (only after confirming everything works)

---

## Step 7: Stripe Configuration

### 7.1 Plugin Setup

The Stripe plugin is installed automatically by `make install`. To configure it:

1. Log in to **wp-admin**
2. Go to **WooCommerce → Settings → Payments**
3. Click **Stripe** and then **Manage**

### 7.2 Webhook

Add the webhook URL in the [Stripe Dashboard](https://dashboard.stripe.com/webhooks):

```
https://www.swapnaarthub.com/?wc-api=wc_stripe
```

Select these events:
- `payment_intent.succeeded`
- `payment_intent.payment_failed`
- `charge.refunded`

### 7.3 Test Mode

1. Enter your **test** publishable and secret keys from Stripe
2. Test a purchase using [Stripe test cards](https://stripe.com/docs/testing#cards):
   - `4242 4242 4242 4242` – successful payment
   - `4000 0000 0000 9995` – insufficient funds

### 7.4 Switch to Live Mode

Once testing is complete:
1. Enter your **live** keys in WooCommerce → Settings → Payments → Stripe
2. Set `STRIPE_TEST_MODE=false` in `.env`
3. Restart containers: `make restart`

---

## Step 8: Post-Installation

### 8.1 Set Up Automated Backups

Add these cron jobs (`crontab -e`):

```bash
# Daily backup at 2:00 AM
0 2 * * * /path/to/swapnaarthub/scripts/backup.sh >> /var/log/sah-backup.log 2>&1

# WordPress WP-Cron replacement – runs every 5 minutes
*/5 * * * * cd /path/to/swapnaarthub && docker compose run --rm wpcli cron event run --due-now --allow-root >> /var/log/sah-wpcron.log 2>&1
```

### 8.2 Configure SMTP Email

1. Go to **wp-admin → WP Mail SMTP → Settings**
2. Choose your SMTP provider (Gmail, Mailgun, SendGrid, etc.)
3. Enter the credentials from your `.env`
4. Use **Email Test** to verify delivery

### 8.3 Add Sample Artwork

1. Log in to **wp-admin**
2. Go to **Artwork → Add Artwork**
3. Add a few test items to verify the shop and gallery display correctly

### 8.4 Run Health Check

```bash
make health-check
```

All checks should report PASS before the site goes live.

---

## Troubleshooting

### Container won't start

```bash
# View logs for the failing container
docker compose logs mysql
docker compose logs wordpress
docker compose logs nginx

# Check container status
docker compose ps
```

Common causes:
- **Port conflict**: Another service is using port 80 or 443. Stop it or change `NGINX_HTTP_PORT` in `.env`.
- **Volume permissions**: Run `docker compose down -v` to remove volumes and start fresh (⚠️ loses data).

### Database connection failed

```bash
# Check MySQL is healthy
docker compose exec mysql mysqladmin ping -u root -p$MYSQL_ROOT_PASSWORD

# View MySQL logs
docker compose logs mysql

# Verify env vars match between MySQL and WordPress
grep -E 'MYSQL_|WORDPRESS_DB' .env
```

Common causes:
- `WORDPRESS_DB_HOST` doesn't match the MySQL service name (`mysql`)
- Credentials in `.env` have mismatched values between `MYSQL_*` and `WORDPRESS_DB_*`

### White Screen of Death (WSOD)

```bash
# Enable WordPress debug mode temporarily
docker compose exec wordpress bash -c "echo 'define(\"WP_DEBUG\", true); define(\"WP_DEBUG_LOG\", true);' >> /var/www/html/wp-config.php"

# View the debug log
docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log
```

After diagnosing, disable debug mode in production.

### SSL Certificate Issues

```bash
# Check certificate status
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm certbot certificates

# Force renewal
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm certbot renew --force-renewal

# Reload Nginx after renewal
docker compose exec nginx nginx -s reload
```

Ensure the domain resolves to the server IP before running Certbot:
```bash
dig +short www.swapnaarthub.com
```

### WooCommerce Not Activating

```bash
# Check PHP version meets requirements (7.4+)
docker compose exec wordpress php -v

# Check for plugin conflicts
docker compose run --rm wpcli plugin list --allow-root

# Reactivate WooCommerce
docker compose run --rm wpcli plugin deactivate woocommerce --allow-root
docker compose run --rm wpcli plugin activate woocommerce --allow-root
```
