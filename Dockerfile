FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip librabbitmq-dev libssl-dev libicu-dev \
 && docker-php-ext-install pdo_mysql intl pcntl sockets \
 && pecl install amqp mongodb && docker-php-ext-enable amqp mongodb \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
