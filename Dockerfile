FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_sqlite pdo_mysql apcu mbstring intl curl

WORKDIR /app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

COPY . .
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN mkdir -p storage && chown -R www-data:www-data storage lang

ENV APP_ENV=production

EXPOSE 8080
