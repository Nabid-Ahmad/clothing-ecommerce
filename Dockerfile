# Stage 1: Build frontend assets with Vite & Tailwind CSS v4
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY app ./app

RUN npm run build

# Stage 2: PHP 8.4 + Apache runtime for Laravel on Render
FROM php:8.4-apache

WORKDIR /var/www/html

# Install system dependencies & PHP extensions (PostgreSQL + GD/WebP + Zip + Intl)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
        libzip-dev \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        pdo_mysql \
        gd \
        zip \
        intl \
        bcmath \
        mbstring \
        opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Recommended PHP production tuning
RUN { \
        echo "upload_max_filesize=16M"; \
        echo "post_max_size=20M"; \
        echo "memory_limit=256M"; \
        echo "opcache.enable=1"; \
        echo "opcache.validate_timestamps=0"; \
        echo "opcache.memory_consumption=128"; \
    } > /usr/local/etc/php/conf.d/laravel.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install PHP dependencies first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

# Copy application source and compiled frontend assets
COPY . .
COPY --from=assets /app/public/build ./public/build

# Optimize Composer autoloader and discover Laravel packages
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi

# Configure Apache VirtualHost and startup script
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
RUN chmod +x /var/www/html/docker/render-start.sh \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 10000

CMD ["/var/www/html/docker/render-start.sh"]
