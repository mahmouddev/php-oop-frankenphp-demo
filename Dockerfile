FROM dunglas/frankenphp:latest

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Expose port
EXPOSE 80

# Start FrankenPHP with composer install
CMD composer install --no-interaction && frankenphp run --config /app/Caddyfile
