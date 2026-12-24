FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql

COPY docker/apache.conf /etc/apache2/conf-enabled/kepuasan-mitra.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-kepuasan-mitra.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

COPY index.php admin.php rekap.php db.php config.php style.css ttd.js logo-*.png ./
COPY data/.htaccess ./data/.htaccess

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1/') === false ? 1 : 0);"

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
