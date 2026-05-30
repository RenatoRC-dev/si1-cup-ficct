#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache

if [ "${RUN_CUP_INSTALL_DB:-false}" = "true" ]; then
    php artisan cup:install-db
fi

if [ "${RUN_CUP_CREATE_ADMIN:-false}" = "true" ]; then
    php artisan cup:create-admin
fi

exec apache2-foreground
