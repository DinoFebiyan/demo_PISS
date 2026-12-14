# -------------------------------------------------------------
# Stage 1: vendor — Install PHP dependencies (no-dev)
# -------------------------------------------------------------
FROM composer:2.8 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-reqs

COPY . .
RUN composer dump-autoload \
    --optimize \
    --no-dev \
    --no-interaction

# -------------------------------------------------------------
# Stage 2: assets — Build frontend assets (CSS/JS via Vite)
# -------------------------------------------------------------
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --frozen-lockfile

COPY . .
RUN npm run build

# -------------------------------------------------------------
# Stage 3: production — PHP 8.2-Apache + Neon Postgres + Render
# -------------------------------------------------------------
FROM php:8.2-apache AS production

# Install system dependencies & PostgreSQL/GD libraries
RUN apt-get update && apt-get install -y \
    curl \
    git \
    unzip \
    zip \
    libpq-dev \
    postgresql-client \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        ctype \
        exif \
        fileinfo \
        gd \
        intl \
        mbstring \
        opcache \
        pdo \
        pdo_pgsql \
        pgsql \
        zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite Apache & arahkan DocumentRoot ke /public
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy php-prod.ini bawaanmu jika ada
COPY docker/php/php-prod.ini $PHP_INI_DIR/conf.d/99-custom.ini

WORKDIR /var/www/html

# Copy vendor & hasil build Vite dari stage sebelumnya
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Copy source code aplikasi
COPY . .

# Pastikan direktori storage lengkap & izin akses benar
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/framework/cache/htmlpurifier storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/storage/framework/cache/htmlpurifier \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan konfigurasi port dinamis Render ($PORT), storage:link, migrate --seed, dan Apache
CMD bash -c "sed -i \"s/80/\${PORT:-80}/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf && php artisan config:clear && php artisan storage:link || true && php artisan migrate --force --seed && apache2-foreground"