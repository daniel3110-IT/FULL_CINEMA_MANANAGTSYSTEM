# CINEHAUS - production image (Variant B in docs/03_guides/GUIDE_Production.md)
# Apache + mod_php. PHP 8.5 throughout (Rev. 36, matching the local host
# installation PHP 8.5.x and the dev stack docker/dev).
FROM php:8.5-apache

# Rev. 39 (F-02): db.php connects via PDO (mysql: DSN). The official
# php:*-apache image ships neither pdo_mysql nor mysqli - both must be
# compiled explicitly, otherwise EVERY request fails with
# "could not find driver".
# Additionally: ldap/intl for the IAM integration (Rev. 33+), if used.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libldap2-dev libicu-dev \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/ \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql ldap intl \
    && rm -rf /var/lib/apt/lists/*

# Rev. 12: upload limits for real posters (admin_films.php, app-side max 5 MB)
RUN { echo 'upload_max_filesize=8M'; echo 'post_max_size=10M'; } \
    > /usr/local/etc/php/conf.d/zz-poster-upload.ini

# Dedicated VirtualHost: DocumentRoot points directly at app/ (front controller)
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Project code (repo context) goes here
COPY app/ /var/www/html/app/

# Rev. 66: production media baseline — strip every Dev/Test seeded media entry
# that the local checkout linked/copied into app/ (clean dirs, ready for real
# operator uploads; the two generic poster placeholders stay).
RUN rm -rf /var/www/html/app/media/movies/posters/* \
           /var/www/html/app/media/movies/backdrops/* \
           /var/www/html/app/media/gallery/* \
           /var/www/html/app/media/ads/* \
           /var/www/html/app/assets/img/cinema_assets/badges/* \
           /var/www/html/app/assets/img/cinema_assets/halls/* \
    && find /var/www/html/app/media/movies/poster -maxdepth 1 \
         \( -type f -o -type l \) \
         \( -name '*_original.*' -o -name '*_placeholder.svg' \) \
         ! -name 'coming_soon_placeholder.svg' \
         ! -name 'special_placeholder.svg' -delete

# Permissions: Apache runs as www-data
RUN chown -R www-data:www-data /var/www/html/app \
    && mkdir -p /var/www/html/app/receipts /var/www/html/app/backups /var/www/html/app/cache \
       /var/www/html/app/media/movies/poster/archiveposter \
       /var/www/html/app/media/movies/posters /var/www/html/app/media/movies/backdrops \
       /var/www/html/app/media/gallery /var/www/html/app/media/ads \
       /var/www/html/app/assets/img/cinema_assets/badges \
       /var/www/html/app/assets/img/cinema_assets/halls \
    && chown -R www-data:www-data /var/www/html/app

EXPOSE 80
