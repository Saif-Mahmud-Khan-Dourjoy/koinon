FROM php:8.3-apache

ARG USER_ID=33
ARG GROUP_ID=33

# Fix file permissions for the container user
RUN if [ $USER_ID -ne 33 ] || [ $GROUP_ID -ne 33 ]; then\
    userdel -f www-data &&\
    if getent group www-data ; then groupdel www-data; fi &&\
    groupadd -g $GROUP_ID www-data &&\
    useradd -l -u $USER_ID -g $GROUP_ID www-data &&\
    chown --changes --silent --no-dereference --recursive --from=33:33 $USER_ID:$GROUP_ID /var/www/html \
;fi

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install required system dependencies
RUN apt-get update &&\
    apt-get install -y \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
        libzip-dev zlib1g-dev \
        libldap2-dev unzip git &&\
    rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg && docker-php-ext-install -j$(nproc) gd
RUN docker-php-ext-install -j$(nproc) zip
RUN docker-php-ext-install -j$(nproc) mysqli pdo pdo_mysql && docker-php-ext-enable pdo_mysql
RUN docker-php-ext-configure ldap && docker-php-ext-install -j$(nproc) ldap

# Enable Apache modules
RUN a2enmod headers && a2enmod rewrite

# Set working directory
WORKDIR /var/www/html/

# Make sure the user has permission to access the workspace
USER www-data

# Ensure required directories exist
RUN mkdir -p \
    src/ \
    assets/ \
    public/ \
    translations/ \
    uploads/ \
    thesis/ \
    lehrauftrag/ \
    studienpreise/ \
    logs/

# Set the correct path for Composer binaries
ENV PATH "$PATH:/var/www/html/vendor/bin"

# Copy only Composer files first for efficient Docker layer caching
COPY --chown=www-data:www-data composer.json ./
# Install dependencies properly
RUN composer install --no-dev --optimize-autoloader --prefer-dist

# Copy remaining application files
COPY --chown=www-data:www-data . .

# Fix permissions
RUN chown -R www-data:www-data /var/www/html


RUN echo "APP_NAME=Koinon" >> .env # Explicitly using the .env file in order to test dotenv

USER root
RUN apt-get update && apt-get install --no-install-recommends --assume-yes --quiet ca-certificates curl git nano nodejs npm &&\
    rm -rf /var/lib/apt/lists/*

RUN pecl install xdebug && docker-php-ext-enable xdebug
# RUN echo 'xdebug.remote_port=9000' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
# RUN echo 'xdebug.remote_enable=1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
# RUN echo 'xdebug.remote_connect_back=1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.mode=develop,debug,profile' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
# RUN echo 'xdebug.client_host=host.docker.internal' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.start_with_request=trigger' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.discover_client_host=1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.var_display_max_data=-1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.var_display_max_depth=-1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo 'xdebug.var_display_max_children=-1' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

RUN echo "upload_max_filesize = 80M" > /usr/local/etc/php/conf.d/uploads.ini
WORKDIR /var/www/html
RUN npm install

USER www-data