FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --include=dev
COPY . .
RUN npm run build

FROM php:8.4-fpm-alpine AS runtime
RUN apk add --no-cache nginx supervisor su-exec curl ca-certificates \
      libpq libpng libjpeg-turbo libwebp freetype libavif oniguruma \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
      postgresql-dev libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev libavif-dev oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-avif \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring gd exif opcache \
    && apk del .build-deps \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -f /etc/nginx/http.d/default.conf

WORKDIR /app/backend
COPY --from=build /app/dist /app/public
# O nginx nunca tem acesso estático ao código, seeds ou campos privados da API.
RUN rm -rf /app/public/api /app/public/index.php /app/public/router.php /app/public/.htaccess
COPY --from=build /app/dist/api /app/backend/public/api
COPY --from=build /app/dist/index.html /app/backend/public/index.html
RUN ln -s /app/public/brand /app/backend/public/brand
COPY content/media /app/backend/content/media
COPY scripts/migrate.php scripts/create-admin.php /app/backend/scripts/
COPY deployment/docker/nginx.conf /etc/nginx/http.d/default.conf
COPY deployment/docker/security-headers.conf /etc/nginx/security-headers.conf
COPY deployment/docker/fastcgi.conf /etc/nginx/sao-pedro-fastcgi.conf
COPY deployment/docker/php.ini /usr/local/etc/php/conf.d/zz-sao-pedro.ini
COPY deployment/docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-sao-pedro.conf
COPY deployment/docker/supervisord.conf /etc/supervisord.conf
COPY --chmod=755 deployment/docker/entrypoint.sh /usr/local/bin/sao-pedro-entrypoint

ENV CMS_STORAGE_DIR=/var/lib/sao-pedro CMS_ENV=production
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
  CMD curl --fail --silent --show-error --max-time 4 'http://127.0.0.1/api/index.php?route=/health' || exit 1
ENTRYPOINT ["sao-pedro-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
