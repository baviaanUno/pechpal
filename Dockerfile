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

# Composer (enkel het programma, uit de officiële Composer-image)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# De code van PechPal in de webmap (zonder config.php en vendor/: zie .dockerignore)
COPY . /var/www/html/

# De autoloader van Composer maken (PSR-4, zie composer.json). --optimize = een vaste lijst van alle klassen.
WORKDIR /var/www/html
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction

# Map voor foto's en handtekeningen bij het afsluiten (issue #38).
# Apache draait als www-data: zonder chown mag PHP hier niets in opslaan.
RUN mkdir -p uploads && chown www-data:www-data uploads

# Startscript: luistert op de poort die Railway kiest ($PORT)
COPY docker/start.sh /usr/local/bin/start-pechpal
RUN chmod +x /usr/local/bin/start-pechpal

CMD ["start-pechpal"]
