#!/bin/sh
set -eu

case "${1:-}" in
    -*) set -- php-fpm "$@" ;;
esac

if [ "${1:-}" = "php-fpm" ]; then
    php artisan setup-code:issue || true
fi

exec "$@"
