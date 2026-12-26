#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -eq 0 ]; then
    echo "usage: $0 IMAGE [IMAGE...]" >&2
    exit 2
fi

failed=0
for image in "$@"; do
    cid="$(docker create "$image")"
    listing="$(docker export "$cid" | tar -t)"
    docker rm "$cid" >/dev/null
    matches="$(printf '%s\n' "$listing" | grep -E '(^|/)(\.env($|\.)|auth\.json$|caddy-root\.crt$|id_rsa$|id_ed25519$|.*\.key$)' || true)"
    if [ -n "$matches" ]; then
        echo "env or secret files found in $image:" >&2
        printf '%s\n' "$matches" >&2
        failed=1
    fi
done

exit "$failed"
