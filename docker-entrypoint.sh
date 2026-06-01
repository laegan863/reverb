#!/bin/bash

set -e

echo "Starting Laravel Reverb setup..."

# Fix storage permissions (volume mount may override build-time permissions)
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for MySQL to be ready
while ! nc -z mysql 3306; do
    echo "Waiting for MySQL to be ready..."
    sleep 2
done

echo "MySQL is ready!"

# Wait for Redis to be ready
while ! nc -z redis 6379; do
    echo "Waiting for Redis to be ready..."
    sleep 2
done

echo "Redis is ready!"

# Run Laravel migrations
echo "Running database migrations..."
php artisan migrate --force

# Run Laravel seeders (optional)
echo "Running database seeders..."
php artisan db:seed --force

# Generate application key if not set
if [ -z "$APP_KEY" ]; then
    echo "Generating application key..."
    php artisan key:generate
fi

# Clear caches
echo "Clearing caches..."
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Start services with supervisor
echo "Starting services with supervisor..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/laravel-reverb.conf
