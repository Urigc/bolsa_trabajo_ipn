FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/*

ENV PORT=10000

RUN sed -ri 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

RUN printf '%s\n' \
    'ServerName localhost' \
    'SetEnvIf X-Forwarded-Proto "https" HTTPS=on' \
    '<Directory /var/www/html/app>' \
    '    Require all denied' \
    '</Directory>' \
    '<Directory /var/www/html/cargas>' \
    '    php_admin_flag engine off' \
    '</Directory>' \
    > /etc/apache2/conf-available/render.conf \
 && a2enconf render

RUN printf '%s\n' \
    'upload_max_filesize=6M' \
    'post_max_size=12M' \
    'expose_php=Off' \
    > /usr/local/etc/php/conf.d/app.ini

COPY . /var/www/html/

RUN mkdir -p /var/www/html/cargas \
 && chown -R www-data:www-data /var/www/html/cargas

EXPOSE 10000

CMD ["apache2-foreground"]
