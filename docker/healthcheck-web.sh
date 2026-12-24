#!/bin/sh
set -eu

out=$(
    SCRIPT_FILENAME=/app/public/index.php \
    SCRIPT_NAME=/index.php \
    REQUEST_METHOD=GET \
    REQUEST_URI=/health \
    cgi-fcgi -bind -connect 127.0.0.1:9000 2>&1
) || exit 1

printf '%s\n' "$out" | tr -d '\r' | grep -q '^Status: 200' || exit 1

body=$(printf '%s\n' "$out" | tr -d '\r' | sed '1,/^$/d')
printf '%s\n' "$body" | grep -qx 'ok' || exit 1
