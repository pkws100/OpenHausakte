FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        bash \
        curl-dev \
        icu-dev \
        libzip-dev \
        libavif-dev \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-avif \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        curl \
        gd \
        intl \
        mbstring \
        pdo_mysql \
        zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN { \
      echo "session.cookie_httponly=1"; \
      echo "session.cookie_samesite=Lax"; \
      echo "upload_max_filesize=20M"; \
      echo "post_max_size=50M"; \
      echo "memory_limit=256M"; \
    } > /usr/local/etc/php/conf.d/openhausakte.ini
