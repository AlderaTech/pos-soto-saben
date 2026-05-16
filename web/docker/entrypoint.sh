#!/bin/sh
set -e

cd /var/www

mkdir -p \
  storage/app/private \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

if [ -d /opt/pos-seed-storage ]; then
  cp -an /opt/pos-seed-storage/. storage/app/private/
fi

php artisan storage:link --force >/dev/null 2>&1 || true
chown -R www-data:www-data storage bootstrap/cache public/storage 2>/dev/null || true

exec "$@"
