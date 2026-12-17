FROM php:8.2-apache

# Extensii PHP: GD (imagini), PDO MySQL (PDO SQLite este inclus implicit)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Apache: rewrite (Front Controller), headers (antete de securitate)
RUN a2enmod rewrite headers

# DocumentRoot = /public (codul sursă, șabloanele și datele nu sunt accesibile din web)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/agrolocal.ini
COPY docker/apache.conf /etc/apache2/conf-available/zz-agrolocal.conf
RUN a2enconf zz-agrolocal

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/logs public/uploads \
    && chown -R www-data:www-data storage public/uploads

COPY docker/start.sh /usr/local/bin/start-agrolocal
RUN sed -i 's/\r$//' /usr/local/bin/start-agrolocal && chmod +x /usr/local/bin/start-agrolocal

EXPOSE 80
CMD ["start-agrolocal"]
