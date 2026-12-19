FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libxml2-dev libonig-dev && docker-php-ext-install intl pdo_mysql zip mbstring && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY . .
RUN composer install --no-interaction --prefer-dist --no-scripts \
    && mkdir -p var assets/vendor \
    && chown -R www-data:www-data var assets/vendor
EXPOSE 80
