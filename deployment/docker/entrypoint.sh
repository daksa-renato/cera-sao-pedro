#!/bin/sh
set -eu
# Um único volume privado, fora do código e da raiz web.
if [ "$CMS_STORAGE_DIR" != /var/lib/sao-pedro ]; then
  echo 'CMS_STORAGE_DIR deve ser /var/lib/sao-pedro nesta imagem.' >&2
  exit 1
fi
mkdir -p "$CMS_STORAGE_DIR/uploads" /run/nginx
chown -R www-data:www-data "$CMS_STORAGE_DIR"
chmod 700 "$CMS_STORAGE_DIR" "$CMS_STORAGE_DIR/uploads"
# Falha de configuração/migração impede publicar uma aplicação incompleta.
su-exec www-data php /app/backend/scripts/migrate.php
nginx -t
exec "$@"
