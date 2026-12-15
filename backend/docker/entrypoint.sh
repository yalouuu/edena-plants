#!/bin/sh
# Prepares the API before the server starts. Other commands, such as bin/console, run directly.
set -e

if [ "$1" = "php-fpm" ]; then
    # The keys are created once, then kept in their volume.
    php bin/console lexik:jwt:generate-keypair --skip-if-exists
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
fi

exec docker-php-entrypoint "$@"
