#!/bin/sh
# Start PechPal in de container.
set -e

# Railway geeft de poort mee in $PORT (lokaal met Docker: 80)
PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Apache op de voorgrond starten (anders stopt de container meteen)
exec apache2-foreground
