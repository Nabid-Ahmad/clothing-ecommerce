#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure writable storage and cache directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Clear any stale cached config before running artisan commands
php artisan config:clear --no-interaction || true

# Link public storage
rm -f public/storage
php artisan storage:link --no-interaction || true

# Run database migrations
php artisan migrate --force --no-interaction

# Run idempotent core seeders
php artisan db:seed --class=RolePermissionSeeder --force --no-interaction
php artisan db:seed --class=SettingsSeeder --force --no-interaction
php artisan db:seed --class=CourierSeeder --force --no-interaction

# Seed default Super Admin only when DEFAULT_ADMIN_PASSWORD is configured (12+ chars in production)
if [ -n "${DEFAULT_ADMIN_PASSWORD:-}" ]; then
    php artisan db:seed --class=AdminUserSeeder --force --no-interaction
else
    echo "Skipping AdminUserSeeder: DEFAULT_ADMIN_PASSWORD is not set."
fi

# Optionally seed demo catalog when empty, and restore demo WebP media on fresh ephemeral local storage
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    SEEDED_FRESH="false"
    if php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        exit(App\Models\Product::query()->count() === 0 ? 0 : 1);
    '; then
        echo "Catalog is empty and SEED_DEMO_DATA=true — seeding demo catalog..."
        php artisan db:seed --class=DemoCatalogSeeder --force --no-interaction
        SEEDED_FRESH="true"
    fi

    if [ "${MEDIA_DISK:-public}" = "public" ]; then
        if [ ! -d "storage/app/public/products" ] || [ -z "$(ls -A storage/app/public/products 2>/dev/null)" ]; then
            echo "Demo media missing on ephemeral storage — restoring WebP product & category images..."
            php artisan db:seed --class=DemoMediaSeeder --force --no-interaction || true
        fi
    elif [ "${SEEDED_FRESH}" = "true" ]; then
        echo "Uploading initial demo WebP media to ${MEDIA_DISK} cloud storage..."
        php artisan db:seed --class=DemoMediaSeeder --force --no-interaction || true
    fi
fi

# Cache configuration, routes, and views for production performance
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Ensure Apache user owns storage and cache (including any newly seeded WebP images)
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground

