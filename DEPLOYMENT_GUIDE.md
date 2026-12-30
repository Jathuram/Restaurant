# Restaurant365 — Deployment & Backup Guide

## Production Checklist
1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
2. Generate a fresh `APP_KEY` via `php artisan key:generate`.
3. Configure dedicated MySQL/MariaDB credentials (never use passwordless `root` in production).
4. Delete or rotate all seeded development accounts (`Password@123`).
5. Configure HTTPS/TLS termination on Nginx/Apache pointing document root to `public/`.
6. Configure SMTP settings (`MAIL_MAILER=smtp`) for password resets.
7. Run optimizations:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm run build
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

## Database Backup & Restore
### Backup (MariaDB / MySQL)
```bash
mysqldump -u restaurant_user -p --single-transaction --routines restaurant365 > backup_$(date +%Y%m%d).sql
```
### Restore
```bash
mysql -u restaurant_user -p restaurant365 < backup_20261227.sql
```
Also back up `storage/app/public/` (uploaded menu images, logos, and expense attachments).
