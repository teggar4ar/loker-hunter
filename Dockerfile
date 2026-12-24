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

FROM base AS prod

ENV APP_ENV=production

COPY --link --chown=1000:1000 composer.json composer.lock ./

USER app

RUN --mount=type=cache,target=/tmp/composer-cache,uid=1000,gid=1000 \
    --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer-cache /tmp/composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY --link --chown=1000:1000 . .

RUN --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/tmp/composer \
    /tmp/composer dump-autoload --no-dev --optimize

EXPOSE 9000

CMD ["php-fpm"]
