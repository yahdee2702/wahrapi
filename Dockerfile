# syntax=docker/dockerfile:1

# ---------- base: PHP 8.3 + ekstensi Laravel ----------
FROM php:8.3-apache AS base
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath exif gd intl opcache pcntl pdo_mysql redis zip ffi
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite remoteip && echo "Listen 8080" > /etc/apache2/ports.conf \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf && a2enconf servername
# Supervisord menjalankan apache, queue worker, Reverb, dan scheduler dalam satu container
RUN apt-get update \
    && apt-get install -y --no-install-recommends supervisor \
    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /var/log/supervisor
COPY docker/supervisord.conf /etc/supervisor/conf.d/app.conf
WORKDIR /var/www/html

# ---------- dev: source code di-mount lewat volume ----------
FROM base AS dev
ARG HOST_UID=1000
ARG HOST_GID=1000
# Samakan UID/GID www-data dengan user host supaya file tidak jadi milik root
RUN groupmod -o -g "${HOST_GID}" www-data && usermod -o -u "${HOST_UID}" www-data \
    && mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
# Dev: jangan cache config/route/view, supaya perubahan kode langsung terbaca
CMD ["sh", "-c", "su -s /bin/sh www-data -c 'php artisan optimize:clear' || true; exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf"]

# ---------- vendor: dependency composer untuk produksi ----------
FROM base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN mkdir -p bootstrap/cache storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --no-dev --optimize

# ---------- assets: build Vite (dilewati bila tidak ada package.json) ----------
FROM node:24-bookworm-slim AS assets
WORKDIR /var/www/html
# Nilai VITE_* ditanam saat build (tidak ada .env di dalam image)
ARG VITE_REVERB_APP_KEY
ARG VITE_REVERB_HOST
ARG VITE_REVERB_PORT=443
ARG VITE_REVERB_SCHEME=https
ENV VITE_REVERB_APP_KEY=$VITE_REVERB_APP_KEY VITE_REVERB_HOST=$VITE_REVERB_HOST \
    VITE_REVERB_PORT=$VITE_REVERB_PORT VITE_REVERB_SCHEME=$VITE_REVERB_SCHEME
COPY --from=vendor /var/www/html ./
RUN if [ -f package-lock.json ]; then npm ci && npm run build; \
    elif [ -f package.json ]; then npm install && npm run build; fi

# ---------- prod: image aplikasi ----------
FROM base AS prod
ENV APP_ENV=production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY --from=vendor --chown=www-data:www-data /var/www/html ./
COPY --from=assets --chown=www-data:www-data /var/www/html/public ./public
RUN rm -rf public/storage && ln -s /var/www/html/storage/app/public public/storage
# Cache dibuat sebagai www-data supaya bisa ditimpa oleh proses Laravel
CMD ["sh", "-c", "su -s /bin/sh www-data -c 'php artisan optimize' && exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf"]
