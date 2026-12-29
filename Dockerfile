FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json vite.config.js ./
RUN npm install

COPY resources ./resources
COPY public ./public
RUN npm run build

FROM php:8.3-cli-alpine

RUN apk add --no-cache \
        git \
        unzip \
        sqlite-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_sqlite zip gd \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN cp -n .env.example .env \
    && mkdir -p /var/lib/laravel-notebook storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && touch /var/lib/laravel-notebook/database.sqlite \
    && composer dump-autoload --optimize \
    && php artisan package:discover --ansi \
    && php artisan storage:link --force \
    && chown -R www-data:www-data storage bootstrap/cache /var/lib/laravel-notebook

CMD ["sh", "-c", "touch /var/lib/laravel-notebook/database.sqlite && php artisan storage:link --force >/dev/null 2>&1 || true && php artisan migrate --force && cd public && php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
