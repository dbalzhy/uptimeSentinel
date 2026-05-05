FROM php:8.3

RUN apt-get update && apt-get install -y \
    libpq-dev \
    libssh-dev \
    git \
    unzip \
    && docker-php-ext-install pdo_pgsql bcmath sockets \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

CMD ["tail", "-f", "/dev/null"]