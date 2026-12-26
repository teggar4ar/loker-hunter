# syntax=docker/dockerfile:1

FROM php:8.5.14-fpm-trixie AS base

WORKDIR /app

RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt,sharing=locked \
    apt-get update \
    && apt-get install -y --no-install-recommends \
        age \
        ca-certificates \
        chromium \
        chromium-driver \
        default-mysql-client \
        fonts-liberation \
        libfcgi-bin \
        libicu-dev \
        libicu76 \
        libzip-dev \
        libzip5 \
    && docker-php-ext-install -j"$(nproc)" bcmath intl pcntl pdo_mysql zip \
    && apt-get purge -y --auto-remove libicu-dev libzip-dev \
    && groupadd --gid 1000 app \
    && useradd --uid 1000 --gid app --create-home --shell /usr/sbin/nologin app \
    && sed -i 's/^user = www-data/;user = www-data/; s/^group = www-data/;group = www-data/' /usr/local/etc/php-fpm.d/www.conf \
    && echo 'memory_limit = 512M' > /usr/local/etc/php/conf.d/app.ini \
    && chown app:app /app

COPY --link --chmod=755 docker/healthcheck-web.sh /usr/local/bin/healthcheck-web.sh
COPY --link --chmod=755 docker/entrypoint-web.sh /usr/local/bin/entrypoint-web.sh
ENTRYPOINT ["/usr/local/bin/entrypoint-web.sh"]
CMD ["php-fpm"]

FROM base AS dev

COPY --link --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --link --from=node:26.15.1-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --link --from=node:26.15.1-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt,sharing=locked \
    --mount=type=cache,target=/root/.npm \
    apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && ln -sf ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && npm install --global pnpm@11.22.0

COPY --link --chown=1000:1000 composer.json composer.lock ./

USER app

RUN --mount=type=cache,target=/tmp/composer-cache,uid=1000,gid=1000 \
    COMPOSER_CACHE_DIR=/tmp/composer-cache composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY --link --chown=1000:1000 . .

RUN composer dump-autoload --optimize

FROM node:26.15.1-trixie-slim AS assets

WORKDIR /app

RUN --mount=type=cache,target=/root/.npm \
    npm install --global pnpm@11.22.0

RUN --mount=type=bind,source=package.json,target=package.json \
    --mount=type=bind,source=pnpm-lock.yaml,target=pnpm-lock.yaml \
    --mount=type=bind,source=pnpm-workspace.yaml,target=pnpm-workspace.yaml \
    --mount=type=cache,target=/pnpm/store \
    pnpm install --frozen-lockfile --ignore-scripts --store-dir /pnpm/store

COPY --link . .

ARG VITE_APP_NAME=Laravel

RUN pnpm build

FROM base AS prod

ENV APP_ENV=production

COPY --link --chown=1000:1000 composer.json composer.lock ./

USER app

RUN --mount=type=cache,target=/tmp/composer-cache,uid=1000,gid=1000 \
    --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer-cache /tmp/composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY --link --chown=1000:1000 . .

COPY --link --chown=1000:1000 --from=assets /app/public/build ./public/build

RUN --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/tmp/composer \
    /tmp/composer dump-autoload --no-dev --optimize

EXPOSE 9000

CMD ["php-fpm"]

# shortcut: caddy runs as the official image's root user so existing root-owned
# caddy_data/caddy_config volumes keep working; switch to a non-root entrypoint
# when volumes can be migrated.
FROM caddy:2.11.9 AS caddy

WORKDIR /app

COPY --link --exclude=index.php --exclude=.htaccess --from=assets /app/public /app/public
COPY --link docker/Caddyfile /etc/caddy/Caddyfile
