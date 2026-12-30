# Swapna Art Hub – Production Deployment Guide

This guide covers everything required to deploy Swapna Art Hub to a production VPS. It assumes you have already followed the [INSTALLATION.md](./INSTALLATION.md) guide for initial setup.

---

## 1. Infrastructure Requirements

| Resource | Minimum | Recommended |
|----------|---------|-------------|
| VPS CPU | 1 vCPU | 2 vCPU |
| VPS RAM | 2 GB | 4 GB |
| Disk | 20 GB SSD | 40 GB SSD |
| OS | Ubuntu 22.04 LTS | Ubuntu 22.04 LTS |
| Docker | 24+ | 24+ |
| Docker Compose | v2 | v2 |
| Outbound port | 25 (SMTP) or use relay | 587/465 (SMTP) |

**Recommended VPS providers:** Hetzner Cloud (CX22), DigitalOcean Droplet (s-2vcpu-2gb), Vultr.

---

## 2. Security Hardening Checklist

Before going live, complete each item:

- [ ] Non-root user created; root SSH login disabled
- [ ] SSH password authentication disabled; key-based auth only
- [ ] UFW firewall enabled; only ports 22, 80, 443 open
- [ ] All `.env` values use strong, unique passwords (20+ chars)
- [ ] `.env` is in `.gitignore` and never committed
- [ ] `WP_DEBUG=false` and `WP_DEBUG_LOG=false` in production
- [ ] WordPress admin URL changed (optional but recommended)
- [ ] WordPress admin user does not use username `admin`
- [ ] Two-factor authentication enabled for admin account
- [ ] MySQL port 3306 NOT exposed publicly (only `127.0.0.1:3306` for dev; remove port binding in prod)
- [ ] Redis not exposed publicly (internal network only)
- [ ] Automatic security updates enabled on the host OS
- [ ] SSL certificate obtained via Let's Encrypt
- [ ] Cloudflare SSL/TLS mode set to **Full (strict)**
- [ ] HSTS enabled in Cloudflare
- [ ] Stripe live keys configured; test mode disabled
- [ ] Admin email is a monitored mailbox
- [ ] Backup cron job configured and tested

Enable automatic OS security updates:

```bash
sudo apt-get install -y unattended-upgrades
sudo dpkg-reconfigure --priority=low unattended-upgrades
```

---

## 3. Environment Variable Reference

All variables are loaded from `.env` in the project root.

### Database

| Variable | Description | Example |
|----------|-------------|---------|
| `MYSQL_ROOT_PASSWORD` | MySQL root password | `str0ngR00tPass!` |
| `MYSQL_DATABASE` | Application database name | `swapnaarthub` |
| `MYSQL_USER` | Application DB user | `wp_swapna` |
| `MYSQL_PASSWORD` | Application DB password | `dbP@ssw0rd!` |
| `WORDPRESS_DB_HOST` | DB host (service name) | `mysql` |
| `WORDPRESS_DB_NAME` | Must match MYSQL_DATABASE | `swapnaarthub` |
| `WORDPRESS_DB_USER` | Must match MYSQL_USER | `wp_swapna` |
| `WORDPRESS_DB_PASSWORD` | Must match MYSQL_PASSWORD | `dbP@ssw0rd!` |
| `WORDPRESS_TABLE_PREFIX` | WP table prefix | `wp_` |

### WordPress

| Variable | Description |
|----------|-------------|
| `WORDPRESS_AUTH_KEY` | WordPress secret key (from api.wordpress.org/secret-key) |
| `WORDPRESS_SECURE_AUTH_KEY` | WordPress secret key |
| `WORDPRESS_LOGGED_IN_KEY` | WordPress secret key |
| `WORDPRESS_NONCE_KEY` | WordPress secret key |
| `WORDPRESS_AUTH_SALT` | WordPress salt |
| `WORDPRESS_SECURE_AUTH_SALT` | WordPress salt |
| `WORDPRESS_LOGGED_IN_SALT` | WordPress salt |
| `WORDPRESS_NONCE_SALT` | WordPress salt |
| `WORDPRESS_DEBUG` | Enable WP_DEBUG (`false` in production) |
| `WORDPRESS_DEBUG_LOG` | Write debug.log (`false` in production) |
| `WP_ENV` | Environment: `development` or `production` |
| `SITE_URL` | Full URL with scheme | `https://www.swapnaarthub.com` |
| `WP_ADMIN_USER` | Admin username |
| `WP_ADMIN_PASSWORD` | Admin password |
| `WP_ADMIN_EMAIL` | Admin email address |

### Redis

| Variable | Description | Example |
|----------|-------------|---------|
| `REDIS_HOST` | Redis service name | `redis` |
| `REDIS_PORT` | Redis port | `6379` |
| `REDIS_PASSWORD` | Redis password | `red1sP@ss!` |

### Nginx

| Variable | Description | Default |
|----------|-------------|---------|
| `NGINX_HTTP_PORT` | HTTP port on host | `80` |

### Stripe

| Variable | Description |
|----------|-------------|
| `STRIPE_TEST_MODE` | `true` for test, `false` for live |
| `STRIPE_SECRET_KEY` | Live: `sk_live_...` / Test: `sk_test_...` |
| `STRIPE_PUBLISHABLE_KEY` | Live: `pk_live_...` / Test: `pk_test_...` |

### SMTP

| Variable | Description | Example |
|----------|-------------|---------|
| `SMTP_HOST` | SMTP server | `smtp.gmail.com` |
| `SMTP_PORT` | SMTP port | `587` |
| `SMTP_USER` | SMTP username | `swapna@gmail.com` |
| `SMTP_PASSWORD` | SMTP password | `app_specific_pass` |
| `SMTP_FROM_EMAIL` | From address for emails | `noreply@swapnaarthub.com` |
| `SMTP_FROM_NAME` | From name | `Swapna Art Hub` |

### Backups

| Variable | Description | Default |
|----------|-------------|---------|
| `BACKUP_DIR` | Local backup directory | `./backups` |
| `BACKUP_RETENTION_DAYS` | Number of backups to keep | `30` |
| `BACKUP_S3_BUCKET` | S3 bucket (optional) | `s3://my-bucket/sah` |

---

## 4. Docker Compose Production Commands

The production stack uses both `docker-compose.yml` and `docker-compose.prod.yml`:

```bash
# Start production stack
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d

# Or using the Makefile shortcut:
make prod-up

# Stop production stack
make prod-down

# View logs
docker compose -f docker-compose.yml -f docker-compose.prod.yml logs -f

# Run WP-CLI command in production
docker compose run --rm wpcli <command> --allow-root

# Check container status
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
```

---

## 5. TLS Certificate Management

Certificates are managed by Certbot (Let's Encrypt) and stored in a Docker volume.

### Obtaining a certificate (first time)

```bash
make certbot
```

This runs:
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm certbot certonly \
  --webroot \
  --webroot-path=/var/www/certbot \
  --email admin@swapnaarthub.com \
  --agree-tos \
  --no-eff-email \
  -d www.swapnaarthub.com \
  -d swapnaarthub.com
```

### Auto-renewal

Certbot certificates expire after 90 days. Set up auto-renewal with a cron job:

```bash
# Renew certificates and reload Nginx (runs daily at 3:30 AM)
30 3 * * * cd /path/to/swapnaarthub && docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm certbot renew --quiet && docker compose exec nginx nginx -s reload >> /var/log/sah-certbot.log 2>&1
```

### Manual renewal check

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm certbot renew --dry-run
```

---

## 6. Cloudflare Setup (Full Strict Mode)

### Why Full (Strict) mode?

In Full (Strict) mode, Cloudflare validates your server's SSL certificate. This requires a valid Let's Encrypt certificate on the server. Without it, the site will show SSL errors.

Steps:
1. Obtain the Let's Encrypt certificate (`make certbot`)
2. Confirm HTTPS works directly on the server: `curl -I https://YOUR_SERVER_IP` (you may see a cert warning for the IP, but it should return a response)
3. In Cloudflare: **SSL/TLS → Overview → Full (strict)**

### Cloudflare Page Rules for WooCommerce

The following pages must bypass the Cloudflare cache to prevent issues with shopping cart sessions:

```
www.swapnaarthub.com/cart*          → Cache Level: Bypass
www.swapnaarthub.com/checkout*      → Cache Level: Bypass
www.swapnaarthub.com/my-account*    → Cache Level: Bypass
www.swapnaarthub.com/wp-admin*      → Cache Level: Bypass
www.swapnaarthub.com/wp-login.php   → Cache Level: Bypass
www.swapnaarthub.com/?*             → Cache Level: Bypass (for query strings)
```

---

## 7. Backup Configuration

### Manual backup

```bash
./scripts/backup.sh
```

or:

```bash
make backup
```

### Automated daily backup (cron)

```bash
# Edit crontab
crontab -e

# Add this line (adjust path):
0 2 * * * /home/swapna/swapnaarthub/scripts/backup.sh >> /var/log/sah-backup.log 2>&1
```

### Backup to S3

Set in `.env`:

```bash
BACKUP_S3_BUCKET=s3://your-s3-bucket-name/swapnaarthub
AWS_ACCESS_KEY_ID=AKIAIOSFODNN7EXAMPLE
AWS_SECRET_ACCESS_KEY=wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY
AWS_DEFAULT_REGION=eu-west-1
```

Backups will upload to S3 after each local backup.

### Verifying backups

```bash
# List recent backups
ls -lh backups/

# Test restore from most recent backup (use staging, not production!)
./scripts/restore.sh backups/backup_YYYY-MM-DD_HH-MM-SS.tar.gz --yes
```

---

## 8. Monitoring Setup

### Built-in health check

```bash
./scripts/health-check.sh
```

or:

```bash
make health-check
```

### Uptime monitoring

Configure an external uptime monitor (free options: UptimeRobot, Freshping) to ping:

```
https://www.swapnaarthub.com
```

Set up email/SMS alerts on downtime.

### Log monitoring

```bash
# Real-time Nginx access log
docker compose exec nginx tail -f /var/log/nginx/access.log

# Real-time Nginx error log
docker compose exec nginx tail -f /var/log/nginx/error.log

# WordPress PHP errors (if debug log is enabled)
docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log

# MySQL slow query log
docker compose exec mysql tail -f /var/log/mysql/mysql-slow.log
```

### Disk space monitoring

Add to crontab:
```bash
# Daily disk space check – alerts if above 80%
0 8 * * * df -h / | awk 'NR==2 {if ($5+0 > 80) print "WARNING: Disk usage is "$5" on swapnaarthub server"}' | mail -s "Disk Alert" admin@swapnaarthub.com
```

---

## 9. Rollback Procedure

If an update breaks the site, roll back to the last good backup:

### Step 1: Identify the last good backup

```bash
ls -lht backups/ | head -20
```

Choose the backup taken just before the problem occurred.

### Step 2: Run the restore script

```bash
./scripts/restore.sh backups/backup_YYYY-MM-DD_HH-MM-SS.tar.gz
```

The script will:
1. Ask for confirmation (or pass `--yes` to skip)
2. Stop WordPress and Nginx
3. Restore the database
4. Restore uploads
5. Restart containers
6. Flush caches
7. Run a health check

### Step 3: Verify

```bash
# Check site is accessible
curl -I https://www.swapnaarthub.com

# Run health check
make health-check
```

### Step 4: Investigate the cause

After restoring, investigate before attempting the update again.

```bash
# Check recent container logs
docker compose logs --since=1h

# Check WordPress debug log
docker compose exec wordpress cat /var/www/html/wp-content/debug.log
```

---

## 10. Zero-Downtime Update Procedure

For non-breaking updates, use the update script which handles maintenance mode automatically:

```bash
./scripts/update-wordpress.sh
```

The script:
1. Puts the site in maintenance mode (visitors see "Be right back" page)
2. Takes a backup
3. Updates WordPress core, plugins, and themes
4. Runs database migrations
5. Clears all caches
6. Removes maintenance mode
7. Runs a health check
8. Emails an update report to the admin

### For zero-downtime blue/green deployments (advanced)

For truly zero-downtime deployments (no maintenance window):
1. Spin up a second container set with the updated code
2. Run migrations against the database with backward-compatible changes only
3. Switch the load balancer to the new containers
4. Decommission the old containers

This setup is beyond the current stack but can be implemented if traffic grows to require it.
