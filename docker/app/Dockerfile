FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    git \
    curl \
    libpq-dev \
    libzip-dev \
    python3 \
    nodejs \
    npm \
    && docker-php-ext-install pdo_pgsql pdo_mysql zip bcmath pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
