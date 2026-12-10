FROM php:7.4-apache

RUN apt-get update \
    && apt-get install -y git unzip libsqlite3-dev libzip-dev \
    && docker-php-ext-install pdo_sqlite zip \
    && a2enmod rewrite \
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
    && composer install --no-interaction --prefer-dist \
    && chown -R www-data:www-data storage bootstrap/cache database

RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

CMD ["sh", "-c", "touch database/database.sqlite && php artisan migrate --force && apache2-foreground"]
