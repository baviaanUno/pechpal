# PechPal op Railway (of elke andere host met Docker): PHP 8.2 + Apache, zoals XAMPP
FROM php:8.2-apache

# PDO-driver voor MySQL (in XAMPP staat die standaard aan)
RUN docker-php-ext-install pdo_mysql

# Belgische tijd (anders staat het uur van een oproep 1 à 2 uur verkeerd)
RUN echo "date.timezone=Europe/Brussels" > /usr/local/etc/php/conf.d/timezone.ini

# Apache: één MPM (prefork, nodig voor mod_php) en .htaccess-bestanden toelaten (issue #47)
RUN a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork rewrite \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# De code van PechPal in de webmap (zonder config.php: zie .dockerignore)
COPY . /var/www/html/

# Startscript: luistert op de poort die Railway kiest ($PORT)
COPY docker/start.sh /usr/local/bin/start-pechpal
RUN chmod +x /usr/local/bin/start-pechpal

CMD ["start-pechpal"]
