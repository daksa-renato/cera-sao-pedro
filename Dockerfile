# São Pedro Cerâmica — imagem de produção (React compilado + API PHP 8.4 + Nginx).
# Banco: PostgreSQL externo (CMS_DATABASE_*). Uploads, sessões e config privada: volume /data/private.
# A migração (scripts/migrate.php) é idempotente e roda a cada início do container.

# 1) Compilação do site e do painel
FROM node:24-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --include=dev
COPY . .
RUN npm run build

# 2) Execução
FROM php:8.4-fpm-alpine
RUN apk add --no-cache nginx su-exec libpq libpng libjpeg-turbo libwebp freetype \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd exif opcache \
 && apk del .build-deps \
 && php -r 'if(!function_exists("imagewebp")||!extension_loaded("pdo_pgsql"))exit(1);'

COPY <<"EOF" /usr/local/etc/php/conf.d/zz-sao-pedro.ini
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 32M
max_execution_time = 60
max_input_time = 120
file_uploads = On
display_errors = Off
log_errors = On
error_log = /proc/self/fd/2
expose_php = Off
date.timezone = America/Sao_Paulo
opcache.enable = 1
opcache.validate_timestamps = 0
opcache.memory_consumption = 128
EOF

COPY <<"EOF" /usr/local/etc/php-fpm.d/zz-sao-pedro.conf
[www]
listen = 127.0.0.1:9000
; Repassa as variáveis do container (CMS_*, SITE_URL, RESEND_*) para o PHP.
clear_env = no
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 4
catch_workers_output = yes
decorate_workers_output = no
EOF

COPY <<"EOF" /etc/nginx/http.d/default.conf
# Nginx do container. HTTPS e domínios ficam no proxy do Coolify (Traefik).
server {
    listen 80 default_server;
    server_name _;
    root /app/dist;
    index index.php;
    client_max_body_size 32m;
    server_tokens off;

    location = /robots.txt  { rewrite ^ /api/index.php?route=/seo/robots last; }
    location = /sitemap.xml { rewrite ^ /api/index.php?route=/seo/sitemap last; }
    location = /llms.txt    { rewrite ^ /api/index.php?route=/seo/llms last; }

    location ~ ^/(?:index\.php|api/index\.php)$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTPS $fastcgi_https if_not_empty;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_read_timeout 60s;
    }
    location ~ ^/api/ { return 404; }
    location ~ \.php$ { return 404; }
    location ~ /\.    { return 404; }

    location /assets/ {
        try_files $uri =404;
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    # /imagens/* e rotas do React caem no index.php (metadados dinâmicos).
    location / {
        try_files $uri /index.php$is_args$args;
    }
}

map $http_x_forwarded_proto $fastcgi_https {
    default "";
    https   on;
}
EOF

COPY --chmod=755 <<"EOF" /usr/local/bin/sao-pedro-entrypoint
#!/bin/sh
# Prepara a pasta privada, aplica a migração idempotente e sobe PHP-FPM + Nginx.
set -eu

STORAGE="${CMS_STORAGE_DIR:-/data/private}"
mkdir -p "$STORAGE"
chown -R www-data:www-data "$STORAGE"
chmod 700 "$STORAGE"

if [ "${CMS_SKIP_MIGRATE:-0}" != "1" ]; then
  tries=0
  until su-exec www-data php /app/scripts/migrate.php; do
    tries=$((tries+1))
    if [ "$tries" -ge 20 ]; then
      echo "Migração falhou após $tries tentativas; verifique CMS_DATABASE_*." >&2
      exit 1
    fi
    echo "Banco indisponível, nova tentativa em 3s ($tries/20)..." >&2
    sleep 3
  done
fi

php-fpm -F &
nginx -g 'daemon off;' &
# Encerra o container se qualquer um dos processos parar (Coolify reinicia).
wait -n 2>/dev/null || wait
exit 1
EOF

WORKDIR /app
COPY --from=build /app/public ./public
COPY --from=build /app/dist ./dist
COPY --from=build /app/scripts ./scripts
COPY --from=build /app/content ./content
COPY --from=build /app/database ./database

ENV CMS_STORAGE_DIR=/data/private \
    CMS_ENV=production
RUN mkdir -p /data/private && chown -R www-data:www-data /data/private && chmod 700 /data/private
VOLUME ["/data/private"]

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
  CMD wget -qO- "http://127.0.0.1/api/index.php?route=/health" | grep -q '"ok":true' || exit 1

ENTRYPOINT ["sao-pedro-entrypoint"]
