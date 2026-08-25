FROM php:7.4-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/app/webroot

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j$(nproc) mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

COPY . /var/www/html

RUN mkdir -p /var/www/html/app/tmp \
    && chown -R www-data:www-data /var/www/html/app/tmp

EXPOSE 80
