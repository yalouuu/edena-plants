# Production image of the API: PHP-FPM, without any development tool.
FROM php:8.5-fpm-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions exif gd intl pdo_mysql
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/app.ini"
COPY docker/production.ini "$PHP_INI_DIR/conf.d/production.ini"

WORKDIR /app
ENV APP_ENV=prod

# The dependencies are installed first: Docker reuses this step until the lock file changes.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
# Only the folders written at runtime belong to the PHP user: the code stays read only.
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && composer dump-env prod \
    && php bin/console cache:warmup \
    && mkdir -p config/jwt public/uploads/plants var/share var/log \
    && chown -R www-data:www-data config/jwt public/uploads var \
    && rm /usr/local/bin/composer /usr/local/bin/install-php-extensions

COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]
