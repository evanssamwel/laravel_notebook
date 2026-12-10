FROM php:8.2-cli-bookworm

RUN apt-get update \
    && apt-get install -y git unzip libsqlite3-dev libzip-dev \
    && docker-php-ext-install pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN cp -n .env.example .env \
    && sed -i \
        -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' \
        -e 's/^DB_DATABASE=.*/DB_DATABASE=\/var\/www\/html\/database\/database.sqlite/' \
        -e 's/^DB_USERNAME=.*/DB_USERNAME=/' \
        -e 's/^DB_PASSWORD=.*/DB_PASSWORD=/' \
        .env \
    && touch database/database.sqlite \
    && composer install --no-interaction --prefer-dist --ignore-platform-req=php --ignore-platform-req=ext-filter \
    && chown -R www-data:www-data storage bootstrap/cache database

CMD ["sh", "-c", "touch database/database.sqlite && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
