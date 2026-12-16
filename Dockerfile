FROM php:8.5-cli-alpine

RUN apk add --no-cache git unzip libzip-dev build-base linux-headers autoconf \
    && docker-php-ext-install zip

COPY --from=ghcr.io/php/pie:bin /pie /usr/local/bin/pie

RUN pie install --no-cache xdebug/xdebug \
    && apk del build-base linux-headers autoconf

COPY ./docker/xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini

WORKDIR /app

COPY . .

CMD ["./vendor/bin/phpunit"]
