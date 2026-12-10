FROM php:7.4-cli-alpine3.15

RUN apk add --no-cache git unzip sqlite-dev libzip-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_sqlite zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN cp -n .env.example .env \
    && sed -i \
        -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' \
        -e 's|^DB_DATABASE=.*|DB_DATABASE=/var/lib/laravel-notebook/database.sqlite|' \
        -e 's/^DB_USERNAME=.*/DB_USERNAME=/' \
        -e 's/^DB_PASSWORD=.*/DB_PASSWORD=/' \
        .env \
    && mkdir -p /var/lib/laravel-notebook \
    && touch /var/lib/laravel-notebook/database.sqlite \
    && composer install --no-interaction --prefer-dist --ignore-platform-req=php --ignore-platform-req=ext-filter \
    && chown -R www-data:www-data storage bootstrap/cache /var/lib/laravel-notebook

CMD ["sh", "-c", "touch /var/lib/laravel-notebook/database.sqlite && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
