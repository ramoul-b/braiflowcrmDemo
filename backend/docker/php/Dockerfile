FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    bash bash-completion curl git zip unzip icu-dev oniguruma-dev \
    libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev linux-headers \
    mariadb-connector-c-dev

RUN docker-php-ext-configure intl \
 && docker-php-ext-install -j$(nproc) pdo pdo_mysql bcmath intl opcache \
 && docker-php-ext-enable opcache

# Composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www/html

CMD ["php-fpm"]

