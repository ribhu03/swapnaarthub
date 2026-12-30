# Swapna Art Hub – Maintenance Guide

This guide describes the routine maintenance tasks required to keep Swapna Art Hub running securely and smoothly.

---

## 1. Daily Health Checks

Run each morning or configure as an automated cron check.

### Manual health check

```bash
./scripts/health-check.sh
```

Expected output: all checks reporting `[PASS]`.

### Automated daily health check (cron)

```bash
# Health check at 7:00 AM – emails admin if any check fails
0 7 * * * /path/to/swapnaarthub/scripts/health-check.sh >> /var/log/sah-health.log 2>&1 || mail -s "ALERT: SAH Health Check FAILED" admin@swapnaarthub.com < /var/log/sah-health.log
```

### What to check daily

- [ ] Site loads at `https://www.swapnaarthub.com`
- [ ] `make health-check` reports all PASS
- [ ] No unexpected orders in WooCommerce (review pending/failed)
- [ ] Check admin email for any automated alerts

---

## 2. Weekly Tasks

Perform each Monday morning (or whenever is convenient).

### Review WooCommerce orders

1. Log in to wp-admin
2. Go to **WooCommerce → Orders**
3. Check for any orders in **Processing** status that have been there more than 2 days
4. Confirm any **Failed** or **Cancelled** orders are expected

### Check backup integrity

```bash
# List last 7 backups
ls -lht backups/ | head -8

# Verify the most recent backup file is not empty
du -sh backups/$(ls -t backups/ | head -1)
```

Expected: backup files should be at least a few MB.

### Review Nginx error log

```bash
# View last 100 error log entries
docker compose exec nginx tail -100 /var/log/nginx/error.log
```

Look for recurring 500 errors, permission denied errors, or unusual patterns.

### Review disk usage

```bash
df -h /
docker system df
```

If Docker images/volumes are consuming too much space:

```bash
# Remove unused images (safe – does not affect running containers)
docker image prune -f

# Remove unused build cache
docker builder prune -f
```

---

## 3. Monthly Tasks

### Security updates

```bash
# Update host OS packages
sudo apt-get update
sudo apt-get upgrade -y
sudo apt-get autoremove -y
```

### WordPress and plugin updates

Use the automated update script:

```bash
./scripts/update-wordpress.sh
```

This handles maintenance mode, backup, updates, and cache clearing automatically.

Alternatively, update manually via WP-CLI:

```bash
# Update core
docker compose run --rm wpcli core update --allow-root

# Update all plugins
docker compose run --rm wpcli plugin update --all --allow-root

# Update all themes
docker compose run --rm wpcli theme update --all --allow-root

# Run database migrations
docker compose run --rm wpcli core update-db --allow-root
```

### Test backup restore

Each month, test that your backups can actually be restored (use a staging environment if available):

```bash
# Pick the most recent backup
LATEST=$(ls -t backups/ | head -1)
echo "Testing restore of: ${LATEST}"

# Dry-run extraction (verify archive is valid)
tar -tzf "backups/${LATEST}" | head -20
```

If you have a staging server:
```bash
# Full restore test on staging
./scripts/restore.sh "backups/${LATEST}" --yes
```

### Review SSL certificate expiry

```bash
# Check certificate expiry (should be more than 30 days)
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm \
  certbot certificates
```

If expiry is under 30 days, renew manually:
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm \
  certbot renew
docker compose exec nginx nginx -s reload
```

### Review and rotate logs

```bash
# Check log file sizes
du -sh /var/log/sah-*.log 2>/dev/null

# Rotate if logs are large (> 50 MB)
truncate -s 0 /var/log/sah-backup.log
truncate -s 0 /var/log/sah-health.log
```

---

## 4. Backup Schedule and Rotation

### Schedule

| Frequency | Time | Script |
|-----------|------|--------|
| Daily | 2:00 AM | `backup.sh` |
| (Optional) Weekly | Sunday 1:00 AM | `backup.sh` with separate retention |

### Cron configuration

```bash
# Daily backup at 2:00 AM – keep 30 days of backups
0 2 * * * /path/to/swapnaarthub/scripts/backup.sh >> /var/log/sah-backup.log 2>&1
```

### Retention policy

The default retention is **30 backups** (configurable via `BACKUP_RETENTION_DAYS` in `.env`).

At daily frequency, this means approximately 30 days of history.

### Offsite storage

Always store backups in a second location. Options:

1. **Amazon S3** – Set `BACKUP_S3_BUCKET` in `.env`. Backups are uploaded automatically after each local backup.
2. **rsync to another server** – Add after the backup script in cron:
   ```bash
   0 3 * * * rsync -az /path/to/swapnaarthub/backups/ user@backup-server:/backups/swapnaarthub/
   ```
3. **Download manually** – Monthly, download the latest backup to your laptop.

---

## 5. Log Management

### Log locations

| Log | Location |
|-----|----------|
| Nginx access log | `/var/log/nginx/access.log` (inside nginx container) |
| Nginx error log | `/var/log/nginx/error.log` (inside nginx container) |
| WordPress debug log | `/var/www/html/wp-content/debug.log` (inside wordpress container) |
| Backup log | `/var/log/sah-backup.log` (host) |
| Health check log | `/var/log/sah-health.log` (host) |

### Accessing logs

```bash
# Nginx access log (live tail)
docker compose exec nginx tail -f /var/log/nginx/access.log

# Nginx error log (live tail)
docker compose exec nginx tail -f /var/log/nginx/error.log

# MySQL general log (if enabled)
docker compose exec mysql tail -f /var/log/mysql/general.log

# WP debug log (if WP_DEBUG_LOG=true)
docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log
```

### Log rotation with logrotate

Create `/etc/logrotate.d/swapnaarthub`:

```
/var/log/sah-*.log {
    daily
    rotate 30
    compress
    delaycompress
    missingok
    notifempty
    create 0644 root root
}
```

---

## 6. Database Optimisation

Run monthly to keep the database lean and fast.

### Via WP-CLI

```bash
# Optimise all WordPress tables
docker compose run --rm wpcli db optimize --allow-root

# Clean up post revisions (keep last 5)
docker compose run --rm wpcli post delete $(docker compose run --rm wpcli post list --post_type=revision --format=ids --numberposts=1000 --allow-root) --force --allow-root 2>/dev/null || true

# Remove expired transients
docker compose run --rm wpcli transient delete --expired --allow-root

# Remove spam and trash comments
docker compose run --rm wpcli comment delete $(docker compose run --rm wpcli comment list --status=spam --format=ids --allow-root) --force --allow-root 2>/dev/null || true
```

### Via MySQL directly

```bash
# Connect to MySQL
docker compose exec -it mysql mysql -u root -p$MYSQL_ROOT_PASSWORD swapnaarthub

# Optimise tables
OPTIMIZE TABLE wp_posts, wp_postmeta, wp_options, wp_usermeta;
EXIT;
```

---

## 7. Image Optimisation

Large, unoptimised images slow down the site and waste storage.

### Recommended image settings for uploads

- Format: JPEG (photos), PNG (artwork with transparency), WebP (modern browsers)
- Maximum dimensions: 2000 x 2000 pixels
- File size: under 500 KB per image (aim for 100–300 KB)

### Regenerate thumbnails after theme changes

If you change the theme or image size settings:

```bash
docker compose run --rm wpcli media regenerate --yes --allow-root
```

> ⚠️ This can take a long time if you have many images. Run during off-peak hours.

### Bulk optimise existing uploads

Install and use the **Smush** or **ShortPixel** plugin via wp-admin for bulk image compression, or use a local tool before uploading:

```bash
# macOS (requires imagemagick)
brew install imagemagick
mogrify -quality 80 -resize 2000x2000\> *.jpg
```

---

## 8. Redis Cache Management

Redis is used as the WordPress object cache to speed up database queries.

### Check Redis status

```bash
# Is Redis running?
docker compose exec redis redis-cli -a $REDIS_PASSWORD ping
# Expected: PONG

# Check memory usage
docker compose exec redis redis-cli -a $REDIS_PASSWORD info memory | grep used_memory_human
```

### Flush Redis cache

```bash
# Via WP-CLI (preferred – also flushes the WP cache layer)
docker compose run --rm wpcli cache flush --allow-root

# Or directly in Redis
docker compose exec redis redis-cli -a $REDIS_PASSWORD FLUSHALL
```

Flush the cache after:
- WordPress or plugin updates
- Changing WooCommerce settings
- Adding/editing many products at once
- After a restore

### Disable and re-enable the cache

```bash
# Disable
docker compose run --rm wpcli redis disable --allow-root

# Re-enable
docker compose run --rm wpcli redis enable --allow-root
```

### Redis memory configuration

Redis is configured with `maxmemory 128mb` and `allkeys-lru` eviction. This means the least recently used cache entries are evicted when memory is full. This is correct behaviour and requires no intervention.

If you see high cache miss rates, increase `maxmemory` in `docker-compose.yml`:
```yaml
command: redis-server --requirepass ${REDIS_PASSWORD} --maxmemory 256mb --maxmemory-policy allkeys-lru
```

---

## 9. WordPress Updates (Safe Update Procedure)

### Before updating

1. Run `make health-check` – confirm all checks pass
2. Check [WordPress.org news](https://wordpress.org/news/) and plugin changelogs for breaking changes
3. Run the update script (handles backup automatically):

```bash
./scripts/update-wordpress.sh
```

### If the update causes problems

1. The script creates a pre-update backup automatically
2. Roll back using the restore script:

```bash
# Find the pre-update backup (created just before the update)
ls -lt backups/ | head -5

./scripts/restore.sh backups/backup_YYYY-MM-DD_HH-MM-SS.tar.gz
```

### Manual update (if the script fails)

```bash
# Put site in maintenance mode
docker compose exec wordpress sh -c "echo '<?php \$upgrading = time(); ?>' > /var/www/html/.maintenance"

# Update
docker compose run --rm wpcli core update --allow-root
docker compose run --rm wpcli plugin update --all --allow-root
docker compose run --rm wpcli theme update --all --allow-root
docker compose run --rm wpcli core update-db --allow-root
docker compose run --rm wpcli cache flush --allow-root
docker compose run --rm wpcli rewrite flush --allow-root

# Remove maintenance mode
docker compose exec wordpress rm -f /var/www/html/.maintenance
```

---

## 10. Plugin Update Policy

### Which plugins to keep up to date

All plugins should be updated, but with varying urgency:

| Priority | Plugins | Action |
|----------|---------|--------|
| **Critical (update within 48h)** | WooCommerce, security-related plugins | Update immediately if security patch |
| **High (update weekly)** | All active plugins | Update with the weekly maintenance script |
| **Low (update monthly)** | Inactive plugins, dev-only plugins | Deactivate and delete if unused |

### Plugin update checklist

Before updating plugins:
- [ ] Check the plugin changelog on WordPress.org for breaking changes
- [ ] Check compatibility with current WordPress version
- [ ] Run the update script (which creates a backup first)
- [ ] After updating, test the checkout flow end-to-end
- [ ] After updating WooCommerce, test adding to cart, cart page, and checkout

### Deactivating unused plugins

Deactivated plugins are still a security risk. Remove plugins you do not use:

```bash
# List all inactive plugins
docker compose run --rm wpcli plugin list --status=inactive --allow-root

# Delete an inactive plugin
docker compose run --rm wpcli plugin delete query-monitor --allow-root
```

> ⚠️ Only remove `query-monitor` from production. Keep it available in development.
