#!/bin/sh
# Pornire container: Apache ascultă pe portul primit de la platforma de hosting (Render setează PORT),
# implicit 80 pentru rularea locală.
set -e
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/logs
chown -R www-data:www-data storage
exec apache2-foreground
