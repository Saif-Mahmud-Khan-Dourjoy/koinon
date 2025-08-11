FROM php:8.3-cli

WORKDIR /app

RUN apt-get update && apt-get install -y \
    unzip \
    git \
    dos2unix \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install -j$(nproc) mysqli pdo pdo_mysql && docker-php-ext-enable pdo_mysql

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN composer global require robmorgan/phinx symfony/yaml vlucas/phpdotenv
ENV PATH="/root/.composer/vendor/bin:${PATH}"

COPY phinx.php /app/phinx.php
COPY db/entrypoint.sh /scripts/entrypoint.sh

# Convert Windows-style line endings to Unix-style line endings
RUN dos2unix /scripts/entrypoint.sh

RUN ["chmod", "+x", "/scripts/entrypoint.sh"]
ENTRYPOINT ["/scripts/entrypoint.sh"]
