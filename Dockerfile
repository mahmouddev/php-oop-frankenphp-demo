FROM dunglas/frankenphp:latest

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install PDO database drivers used by the ORM teaching series.
# pdo_sqlite ships built-in with the upstream PHP build, but we install
# the others via docker-php-ext-install for parity across drivers.
RUN install-php-extensions \
        pdo_sqlite \
        pdo_mysql \
        pdo_pgsql

# Set working directory
WORKDIR /app

# Expose port
EXPOSE 80

# Start FrankenPHP with composer install
CMD composer install --no-interaction && frankenphp run --config /app/Caddyfile
