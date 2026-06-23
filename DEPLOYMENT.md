# ViaNet Deployment Guide

This guide covers the deployment process for the ViaNet WiFi Hotspot Management System.

## Prerequisites

- Server with Ubuntu 20.04+ or similar
- Docker and Docker Compose installed
- SSL certificate (Let's Encrypt recommended)
- Domain name configured
- MPESA developer/production credentials
- SMS provider credentials (Africa's Talking or Twilio)
- Sentry DSN (optional but recommended)
- S3 bucket or similar storage for backups (optional)

## Quick Start (Docker)

### 1. Clone Repository
```bash
git clone https://github.com/your-org/vianet.git
cd vianet
```

### 2. Configure Environment
```bash
cp .env.example .env
nano .env
```

Update the following variables:
- `APP_URL` - Your production domain
- `DB_*` - Database credentials
- `MPESA_*` - MPESA credentials
- `SMS_*` - SMS provider credentials
- `SENTRY_LARAVEL_DSN` - Sentry DSN (optional)

### 3. Build and Start Services
```bash
docker-compose up -d --build
```

### 4. Run Migrations
```bash
docker-compose exec app php artisan migrate --force
```

### 5. Clear Cache
```bash
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan route:clear
docker-compose exec app php artisan view:clear
```

### 6. Create Admin User
```bash
docker-compose exec app php artisan tinker
```
```php
use App\Models\User;
use App\Models\Organization;

$org = Organization::create([
    'name' => 'Default Organization',
    'slug' => 'default',
]);

User::create([
    'name' => 'Admin',
    'email' => 'admin@example.com',
    'password' => bcrypt('secure_password'),
    'organization_id' => $org->id,
]);
```

## Manual Deployment (Without Docker)

### 1. Server Setup

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install -y nginx mysql-server redis-server php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-xml php8.2-bcmath php8.2-gd php8.2-zip php8.2-curl composer git

# Install Node.js (for asset compilation)
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

### 2. Configure MySQL

```bash
sudo mysql_secure_installation
```

Create database:
```sql
CREATE DATABASE vianet_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'vianet_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON vianet_production.* TO 'vianet_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Configure Nginx

Create Nginx config:
```bash
sudo nano /etc/nginx/sites-available/vianet
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name your-domain.com;
    root /var/www/vianet/public;

    ssl_certificate /etc/ssl/certs/your-domain.com.crt;
    ssl_certificate_key /etc/ssl/private/your-domain.com.key;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php index.html;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/vianet /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### 4. Deploy Application

```bash
# Clone repository
sudo git clone https://github.com/your-org/vianet.git /var/www/vianet
cd /var/www/vianet

# Install dependencies
composer install --no-dev --optimize-autoloader
npm install
npm run build

# Set permissions
sudo chown -R www-data:www-data /var/www/vianet
sudo chmod -R 755 /var/www/vianet/storage
sudo chmod -R 755 /var/www/vianet/bootstrap/cache

# Configure environment
cp .env.example .env
nano .env

# Generate key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### 5. Configure Queue Worker

Create systemd service:
```bash
sudo nano /etc/systemd/system/vianet-queue.service
```

```ini
[Unit]
Description=ViaNet Queue Worker
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/vianet
ExecStart=/usr/bin/php /var/www/vianet/artisan queue:work --sleep=3 --tries=3
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable vianet-queue
sudo systemctl start vianet-queue
```

### 6. Configure Scheduler

Create systemd service:
```bash
sudo nano /etc/systemd/system/vianet-scheduler.service
```

```ini
[Unit]
Description=ViaNet Scheduler
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/vianet
ExecStart=/usr/bin/php /var/www/vianet/artisan schedule:work
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable vianet-scheduler
sudo systemctl start vianet-scheduler
```

## SSL Certificate Setup (Let's Encrypt)

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com
```

## Monitoring Setup

### Health Check
Access: `https://your-domain.com/health`

Expected response:
```json
{
  "status": "healthy",
  "timestamp": "2026-06-18T09:00:00.000000Z",
  "checks": {
    "database": { "status": "healthy" },
    "cache": { "status": "healthy" },
    "redis": { "status": "healthy" },
    "storage": { "status": "healthy" },
    "queue": { "status": "healthy" }
  }
}
```

### Sentry Integration
1. Create Sentry project
2. Add `SENTRY_LARAVEL_DSN` to `.env`
3. Add `SentryServiceProvider` to `config/app.php` providers

## Backup Configuration

### Local Storage
```bash
# In .env
BACKUP_DISK=local
```

### S3 Storage
```bash
composer require aws-sdk-php/laravel
```

```bash
# In .env
BACKUP_DISK=s3
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-backup-bucket
AWS_URL=https://your-bucket.s3.amazonaws.com
```

## Troubleshooting

### Database Connection Failed
```bash
# Check MySQL status
sudo systemctl status mysql

# Check credentials in .env
# Ensure database exists
```

### Queue Not Processing
```bash
# Check queue worker status
sudo systemctl status vianet-queue

# Restart queue worker
sudo systemctl restart vianet-queue

# Check queue logs
tail -f /var/www/vianet/storage/logs/queue.log
```

### Cache Issues
```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Restart Redis
sudo systemctl restart redis
```

### Permission Issues
```bash
# Fix storage permissions
sudo chown -R www-data:www-data /var/www/vianet/storage
sudo chmod -R 755 /var/www/vianet/storage
sudo chmod -R 755 /var/www/vianet/bootstrap/cache
```

## Rollback Procedure

### Database Rollback
```bash
php artisan migrate:rollback --step=1
```

### Code Rollback
```bash
git checkout previous-version
composer install --no-dev --optimize-autoloader
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
sudo systemctl reload php8.2-fpm
sudo systemctl reload nginx
```

### Restore from Backup
```bash
# Using BackupService
php artisan backup:restore database backup_file.sql.gz
```

## Performance Tuning

### PHP-FPM Configuration
Edit `/etc/php/8.2/fpm/pool.d/www.conf`:
```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500
```

### MySQL Configuration
Edit `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
innodb_buffer_pool_size = 2G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
query_cache_size = 64M
query_cache_limit = 2M
```

### Redis Configuration
Edit `/etc/redis/redis.conf`:
```
maxmemory 512mb
maxmemory-policy allkeys-lru
```

## Security Hardening

### Firewall Configuration
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### Fail2Ban Installation
```bash
sudo apt install fail2ban
sudo systemctl enable fail2ban
sudo systemctl start fail2ban
```

## Support

For deployment issues, contact:
- Development Team: dev@your-domain.com
- DevOps Team: devops@your-domain.com
