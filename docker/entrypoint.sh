#!/bin/sh
set -e

php artisan config:cache
php artisan view:cache
php artisan event:cache

case "${CONTAINER_ROLE:-web}" in
  web)
    php artisan migrate --force
    exec frankenphp php-server --root public/ --listen ":${PORT:-8080}"
    ;;
  scheduler)
    # Retraits Wave (toutes les 5 min), sauvegardes, purge des comptes
    # clôturés : voir withSchedule() dans bootstrap/app.php.
    exec php artisan schedule:work
    ;;
  *)
    echo "CONTAINER_ROLE inconnu : ${CONTAINER_ROLE}" >&2
    exit 1
    ;;
esac
