FROM php:8.1-apache

# Install PHP extensions required for MySQL
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Enable Apache mod_rewrite for pretty URLs (/blogs/<slug>)
RUN a2enmod rewrite

# Configure Apache to allow .htaccess overrides
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# PHP settings
RUN { \
    echo 'upload_max_filesize = 32M'; \
    echo 'post_max_size = 32M'; \
    echo 'memory_limit = 256M'; \
    echo 'date.timezone = Asia/Ho_Chi_Minh'; \
} > /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html
