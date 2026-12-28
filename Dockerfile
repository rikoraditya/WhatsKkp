FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql
RUN { \
      echo 'upload_max_filesize=12M'; \
      echo 'post_max_size=14M'; \
      echo 'memory_limit=128M'; \
    } > /usr/local/etc/php/conf.d/uploads.ini
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads
