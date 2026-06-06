FROM php:8.2-fpm

WORKDIR "/application"


RUN apt-get update && apt-get install -y \
    passwd \
    libzip-dev \
    zip \
    libicu-dev \
    libpq-dev \
    curl \
    supervisor \
    libssl-dev \
    postgresql-client \
    && rm -rf /var/lib/apt/lists/*

RUN usermod -u 1000 www-data && groupmod -g 1000 www-data

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
    && docker-php-ext-install zip intl pdo_pgsql pgsql pcntl bcmath sockets

RUN pecl install redis && docker-php-ext-enable redis

COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh
