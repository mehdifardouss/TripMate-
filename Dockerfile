# Image de départ : PHP 8.3 avec le serveur web Apache
FROM php:8.3-apache

# Installation du pilote qui permet à PHP de parler à PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
