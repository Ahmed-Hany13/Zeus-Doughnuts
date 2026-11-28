# Production Deployment & Hardening Checklist

Use this checklist before and during every production deployment of Zeus Donuts.

## 1. Web Server & Document Root
- [ ] Point the web server (`nginx` `root` / Apache `DocumentRoot`) strictly to `/var/www/zeus-donuts/public` — **never** the project root.
- [ ] Block direct access to `.env`, `.git`, `storage/`, `vendor/`, and hidden files (`location ~ /\.(?!well-known) { deny all; }`).
- [ ] Terminate TLS (HTTPS) at Nginx/Cloudflare and redirect all HTTP (`:80`) traffic to HTTPS (`:443`).

## 2. Environment Configuration (`.env`)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL=https://your-domain.com`
- [ ] Strong `APP_KEY` generated via `php artisan key:generate`
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `TRUSTED_PROXIES` set to exact proxy/Cloudflare CIDR ranges (never `*`, leave empty if direct)
- [ ] `HSTS_MAX_AGE=300` initially (raise to `31536000` after verifying HTTPS), `HSTS_INCLUDE_SUBDOMAINS=false`
- [ ] `LOG_CHANNEL=daily` and `LOG_DAILY_DAYS=14`
- [ ] Least-privilege DB user (only `SELECT, INSERT, UPDATE, DELETE` on the app database)
- [ ] Never run `DatabaseSeeder` in production (guarded by `RuntimeException`)

## 3. Laravel Build & Caching
Run on every deploy:
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 4. File & Directory Permissions
```bash
# Owned by deploy/web user (e.g. www-data)
chmod 600 .env
find storage bootstrap/cache -type d -exec chmod 775 {} \;
find storage bootstrap/cache -type f -exec chmod 664 {} \;
```
- [ ] Ensure `public/storage` symlink points to `storage/app/public`.
- [ ] Ensure PHP execution is disabled inside `storage/app/public` in Nginx/Apache.

## 5. Scheduled Database Backups
Add a daily cron job (with off-site/encrypted storage and 14–30 day retention):
```cron
0 2 * * * mysqldump --single-transaction --routines --triggers -u "$DB_BACKUP_USER" -p"$DB_BACKUP_PASS" "$DB_DATABASE" | gzip > /var/backups/zeus-donuts/db-$(date +\%F).sql.gz && find /var/backups/zeus-donuts -name 'db-*.sql.gz' -mtime +14 -delete
```

## 6. Log Rotation
- [ ] Laravel `LOG_CHANNEL=daily` with `LOG_DAILY_DAYS=14` rotates `storage/logs/laravel-YYYY-MM-DD.log`.
- [ ] Configure `/etc/logrotate.d/zeus-donuts` for Nginx/PHP-FPM and any worker logs:
```text
/var/www/zeus-donuts/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

## 7. Automated Verification
Run the pre-flight check script on the production server:
```bash
bash scripts/prod-check.sh
```
