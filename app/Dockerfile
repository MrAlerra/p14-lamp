FROM php:8.3-apache
LABEL autor="Alejandro Ramos" practica="P14 Portainer - punto 3"
# La imagen oficial no trae el driver de MySQL/MariaDB para PDO
RUN docker-php-ext-install pdo_mysql
COPY src/ /var/www/html/
EXPOSE 80
