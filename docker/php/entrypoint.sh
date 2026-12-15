#!/bin/sh
set -e
cd /var/www/html

php artisan package:discover --ansi >/dev/null 2>&1 || true

# Solo el servicio "backend" migra al arrancar
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

# Cache de configuracion (no se usa en comandos de una sola vez)
if [ "${CACHE_CONFIG:-false}" = "true" ]; then
    php artisan config:cache
    php artisan event:cache
fi

exec "$@"
