FROM php:8.4-cli-alpine

# Install system dependencies, PHP utility, and Node.js with npm
RUN apk add --no-cache \
    bash \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    supervisor \
    nodejs \
    npm \
    su-exec

# Install chokidar globally
RUN npm install -g chokidar

# CRUCIAL CONFIGURATION: Tells Node where to find the global chokidar
ENV NODE_PATH=/usr/local/lib/node_modules

# Install required PHP extensions and Swoole
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql zip pcntl gd swoole opcache redis

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

# Create a non-root user matching the host UID/GID to avoid permission issues
ARG USER_ID=1000
ARG GROUP_ID=1000

RUN addgroup -g ${GROUP_ID} -S appuser && \
    adduser -u ${USER_ID} -G appuser -S appuser -D

WORKDIR /var/www

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache && \
    chown -R appuser:appuser storage bootstrap/cache

EXPOSE 8000

# Copies the startup script into the container
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Grants execution permission to the script and fixes Windows line endings (CRLF) if necessary
RUN chmod +x /usr/local/bin/entrypoint.sh && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh

# define the script with the initialization command
ENTRYPOINT ["entrypoint.sh"]
