FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/

RUN a2enmod rewrite \
    && mkdir -p /var/www/html/user/uploads \
    && chown -R www-data:www-data /var/www/html \
    && printf 'DirectoryIndex cityGuard.php index.php index.html\n' > /etc/apache2/conf-available/cityguard.conf \
    && a2enconf cityguard

EXPOSE 80
