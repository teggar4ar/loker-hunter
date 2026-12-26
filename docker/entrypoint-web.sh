#!/bin/sh
set -eu

if [ "${1:-}" = "php-fpm" ]; then
    php artisan setup-code:issue || true
fi

exec "$@"
