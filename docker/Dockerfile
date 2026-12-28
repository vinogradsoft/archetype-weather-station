FROM composer:2 AS composer
FROM alpine:3.22 AS php
RUN apk add --no-cache ca-certificates unzip \
        php84 php84-ctype php84-curl php84-dom php84-fileinfo php84-iconv php84-mbstring \
        php84-opcache php84-openssl php84-pcntl php84-pdo_pgsql php84-pecl-amqp \
        php84-phar php84-session php84-simplexml php84-sodium php84-tokenizer \
        php84-xml php84-xmlreader php84-xmlwriter php84-zip \
    && ln -sf /usr/bin/php84 /usr/local/bin/php
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app

FROM node:24-alpine AS ui
WORKDIR /ui
COPY frontend/package*.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
COPY api/translations/ui.*.json /api/translations/
RUN npm test && npm run build

FROM php AS dependencies
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY api/composer.* ./
RUN COMPOSER_HOME=/opt/composer composer install --no-interaction --prefer-dist --no-scripts --no-progress

# The host checkout replaces /app. Reuse the locked archives as the host user.
FROM dependencies AS generator
ENV COMPOSER_HOME=/opt/composer HOME=/tmp
RUN echo '{"config":{"cache-read-only":true}}' > "$COMPOSER_HOME/config.json"
USER nobody
CMD ["sh", "-ec", "composer install --no-interaction --prefer-dist --no-scripts --no-progress && composer check-mappings && composer generate"]

FROM dependencies AS app
COPY api/ ./
RUN composer check-mappings && composer generate \
    && mkdir -p var/cache var/log && chown -R nobody:nobody var
COPY --from=ui /ui/dist/ public/
USER nobody
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/router.php"]
