FROM php:8.3-apache

# Driver PDO para hablar con MariaDB
RUN docker-php-ext-install pdo_mysql

# Permite que el exporter lea /server-status desde la red Docker
RUN a2enmod status && printf '<IfModule mod_status.c>\nExtendedStatus On\n<Location "/server-status">\n    SetHandler server-status\n    Require all granted\n</Location>\n</IfModule>\n' > /etc/apache2/mods-available/status.conf
