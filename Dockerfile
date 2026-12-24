# syntax=docker/dockerfile:1

FROM php:8.5.14-fpm-trixie AS base

WORKDIR /app

ENV COMPOSER_ALLOW_SUPERUSER=1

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
    && chown app:app /app

RUN echo 'memory_limit = 512M' > /usr/local/etc/php/conf.d/app.ini

COPY --chmod=755 docker/healthcheck-web.sh /usr/local/bin/healthcheck-web.sh

FROM base AS dev

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:26.15.1-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:26.15.1-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && ln -sf ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && npm install --global pnpm@11.22.0

COPY --chown=app:app . .

USER app

RUN composer install --no-interaction --prefer-dist --optimize-autoloader

FROM base AS prod

ENV APP_ENV=production

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --chown=app:app . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && rm /usr/bin/composer \
    && chown -R app:app /app

USER app

EXPOSE 9000

CMD ["php-fpm"]
