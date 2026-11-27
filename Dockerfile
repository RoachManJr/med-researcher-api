# Production image for Railway (or any Docker host): PHP 8.3 + Apache.
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql mysqli \
    && a2enmod rewrite headers \
    && rm -f /etc/apache2/sites-enabled/000-default.conf \
    && : > /etc/apache2/ports.conf

COPY docker/apache.conf /etc/apache2/sites-enabled/app.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first so Docker can cache this layer.
COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && chown -R www-data:www-data /var/www/html

ENV PORT=8080 \
    APP_DEBUG=false \
    DB_AUTO_SETUP=true

EXPOSE 8080

# Create + seed the database on first boot (skipped if tables exist), then start Apache.
CMD ["sh", "-c", "if [ \"$DB_AUTO_SETUP\" = \"true\" ]; then php database/setup.php || echo '[setup] skipped, starting anyway'; fi; exec apache2-foreground"]
