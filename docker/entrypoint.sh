#!/bin/bash

if [ "$(id -u)" = "0" ]; then
    mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

    chown -R appuser:appuser storage bootstrap/cache

    if [ -f .env ]; then
        chown appuser:appuser .env
    fi

    exec su-exec appuser "$0" "$@"
fi

# If the vendor folder does not exist, run composer install
if [ ! -d "vendor" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction
fi

# If the .env file does not exist, create it from .env.example
if [ ! -f .env ]; then
    echo "Creating .env file..."
    cp .env.example .env
fi

# If the APP_KEY is empty or missing, generate a new key
if ! grep -q "^APP_KEY=base64:" .env || [ -z "$(grep '^APP_KEY=' .env | cut -d '=' -f 2)" ]; then
    echo "Generating application key (APP_KEY)..."
    php artisan key:generate --no-interaction
fi
# ---------------------------------

# If the Octane package is not in composer.json, install it
if ! grep -q "laravel/octane" composer.json; then
    echo "Installing Laravel Octane..."
    composer require laravel/octane --no-interaction
fi

# If the Octane configuration file does not exist, run the installer
if [ ! -f "config/octane.php" ]; then
    echo "Configuring Laravel Octane with Swoole..."
    php artisan octane:install --server=swoole --no-interaction
fi

# Run pending migrations; Laravel tracks executed migrations and skips them on later starts.
echo "Running database migrations..."
php artisan migrate --force

# ---------------------------------

echo "Starting Laravel Octane with Swoole server on 0.0.0.0:8000"
# Executes the final Octane command and keeps the container running
exec php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --watch