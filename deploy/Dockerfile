FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
      nginx supervisor unzip libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libicu-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl bcmath opcache exif \
 && apt-get clean \
 && unlink /etc/nginx/sites-enabled/default
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-maxmede.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-maxmede.conf
COPY nginx.conf /etc/nginx/conf.d/maxmede.conf
COPY supervisord.conf /etc/supervisor/conf.d/maxmede.conf
WORKDIR /var/www/backend
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
