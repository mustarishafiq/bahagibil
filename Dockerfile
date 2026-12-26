FROM node:22-alpine AS page
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources resources
RUN npm run build

FROM dunglas/frankenphp:1-php8.3-alpine
RUN apk add --no-cache tesseract-ocr tesseract-ocr-data-eng tesseract-ocr-data-msa
RUN install-php-extensions exif gd opcache pdo_sqlite @composer \
    # Not needed above port 1024, and it stops the program from starting without extra rights.
    && setcap -r /usr/local/bin/frankenphp
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
COPY --from=page /app/public/build public/build
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/app/private \
    && chown -R www-data:www-data storage bootstrap/cache /data /config
RUN printf "upload_max_filesize=11M\npost_max_size=12M\n" > "$PHP_INI_DIR/conf.d/bahagibil.ini"
ENV SERVER_NAME=:8080 LOG_CHANNEL=stderr
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --start-period=15s CMD wget -qO- http://127.0.0.1:8080/up || exit 1
CMD ["sh", "-c", "php artisan migrate --force && exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile"]
