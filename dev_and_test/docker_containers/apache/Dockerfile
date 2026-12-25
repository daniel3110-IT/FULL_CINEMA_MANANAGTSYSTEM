# CINEHAUS dev web image: Apache 2.4 + PHP 8.5 (mod_php) with all required
# extensions: mysqli, gd, zip, intl, ldap, imagick (Rev. 33: OpenLDAP-Anbindung,
# app/includes/ldap_client.php; Rev. 36: PHP 8.3 -> 8.5).
# Hinweis: curl, mbstring, xml und opcache sind im offiziellen php-Image
# bereits statisch eingebaut (deshalb die früheren "already loaded"-Warnungen
# und der oniguruma-Build-Fehler bei mbstring). Sie werden NICHT neu kompiliert.
FROM php:8.5-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
        libzip-dev libicu-dev libmagickwand-dev \
        libldap2-dev default-mysql-client curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/ \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli pdo_mysql gd zip intl ldap \
    && pecl install imagick \
    && docker-php-ext-enable imagick \
    && a2enmod rewrite headers deflate \
    && echo 'ServerName localhost' \
         > /etc/apache2/conf-available/global-servername.conf \
    && a2enconf global-servername \
    && rm -rf /var/lib/apt/lists/*

# Hardening defaults for local dev (never for production).
COPY php-dev.ini /usr/local/etc/php/conf.d/zz-cinehaus-dev.ini

# Project vhost (mounts ../../app as DocumentRoot via compose).
COPY cinehaus-dev.conf /etc/apache2/sites-available/cinehaus-dev.conf
RUN a2dissite 000-default.conf && a2ensite cinehaus-dev.conf

EXPOSE 80