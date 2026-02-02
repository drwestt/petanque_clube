# Deployment Guide - My Sport Book (Petanque Club)

## Prerequisites

- PHP 8.1+
- Composer
- Node.js & NPM
- MySQL/MariaDB
- Supervisor (for queues)

## Installation

```bash
# Install dependencies
composer install --optimize-autoloader --no-dev
npm install && npm run build

# Environment
cp .env.example .env
php artisan key:generate

# Database
php artisan migrate --force

# Cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Cron Job (REQUIRED)

The application requires a cron job to send reminder emails (24h and 1h before appointments).

**Add this entry to your server's crontab:**

```bash
* * * * * cd /var/www/html/petanque_club && php artisan schedule:run >> /dev/null 2>&1
```

To add it:
```bash
crontab -e
```

Then paste the line above.

### What the scheduler does:
- **SendBookingReminders** (every 15 minutes): Sends reminder emails to guests 24h and 1h before their appointments

## Queue Worker (Optional but Recommended)

For better performance, use a queue worker to handle email sending asynchronously.

### Using Supervisor

Create `/etc/supervisor/conf.d/booktome-worker.conf`:

```ini
[program:booktome-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/petanque_club/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/html/petanque_club/storage/logs/worker.log
stopwaitsecs=3600
```

Then:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start booktome-worker:*
```

## Environment Variables

Key variables to configure in `.env`:

```env
APP_NAME="Book To Me"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=booktome
DB_USERNAME=your_user
DB_PASSWORD=your_password

# Mail (required for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=your_smtp_user
MAIL_PASSWORD=your_smtp_password
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"

# PayPal (for subscriptions)
PAYPAL_MODE=live
PAYPAL_LIVE_CLIENT_ID=xxx
PAYPAL_LIVE_CLIENT_SECRET=xxx
PAYPAL_SUBSCRIPTION_PLAN_ID=xxx

# Pro Plan Price
PRO_PRICE=8
```

## Permissions

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

## SSL Certificate

Use Let's Encrypt for free SSL:
```bash
sudo certbot --nginx -d yourdomain.com
```

## Checklist Before Go-Live

- [ ] `.env` configured with production values
- [ ] `APP_DEBUG=false`
- [ ] Cron job added for scheduler
- [ ] Mail configuration tested
- [ ] PayPal in live mode with correct credentials
- [ ] SSL certificate installed
- [ ] Database backups configured
