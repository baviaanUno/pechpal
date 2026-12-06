#!/bin/sh
# Start PechPal in de container.
set -e

# Railway geeft de poort mee in $PORT (lokaal met Docker: 80)
PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Database installeren als ze nog leeg is. MySQL kan nog aan het opstarten zijn: max. 10 keer proberen.
for attempt in 1 2 3 4 5 6 7 8 9 10; do
    if php /var/www/html/database/install.php; then
        break
    fi
    echo "Database nog niet klaar (poging $attempt), opnieuw over 3 seconden..."
    sleep 3
done

# Apache op de voorgrond starten (anders stopt de container meteen)
exec apache2-foreground
