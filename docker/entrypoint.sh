#!/bin/sh
set -e

mkdir -p /var/www/html/data
if [ ! -f /var/www/html/data/.htaccess ]; then
    printf 'Require all denied\n' > /var/www/html/data/.htaccess
fi

chown -R www-data:www-data /var/www/html/data
chmod 750 /var/www/html/data

exec apache2-foreground
