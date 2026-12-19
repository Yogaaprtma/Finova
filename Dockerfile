# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Build PHP dependencies (Composer) + Frontend assets (Wayfinder + Vite)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-bookworm AS builder

WORKDIR /app

# System packages & PHP extensions required for Composer + Laravel Artisan (Wayfinder)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
    && install-php-extensions \
        pdo_pgsql \
        pgsql \
        bcmath \
        intl \
        zip \
        gd \
        exif \
    && rm -rf /var/lib/apt/lists/*

# Composer & Node.js 22 (needed so Vite + @laravel/vite-plugin-wayfinder can invoke php artisan)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/bin /usr/local/bin
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

# Install PHP production dependencies (cached layer)
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

# Install Node dependencies (cached layer)
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

# Copy full application source
COPY . .

# Prepare directories, discover packages, and build production Vite + Wayfinder bundle
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= npm run build \
    && rm -rf node_modules \
    && rm -rf bootstrap/cache/*.php

# ==============================================================================
# Stage 2: Lean FrankenPHP Production Runtime (single process, low RAM)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-bookworm AS runtime

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
    && install-php-extensions \
        pdo_pgsql \
        pgsql \
        bcmath \
        intl \
        zip \
        opcache \
        gd \
        exif \
    && rm -rf /var/lib/apt/lists/*

# Production PHP & FrankenPHP Caddyfile configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/99-finova.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/finova-entrypoint
RUN chmod +x /usr/local/bin/finova-entrypoint

# Copy built application (PHP + vendor + Vite public/build) without node_modules
COPY --from=builder /app /app

ENV APP_ENV=production \
    APP_DEBUG=false \
    PORT=8080 \
    RUN_MIGRATIONS=true \
    LOG_CHANNEL=stderr

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD sh -c 'curl -fsS "http://127.0.0.1:${PORT:-8080}/up" || exit 1'

ENTRYPOINT ["/usr/local/bin/finova-entrypoint"]
