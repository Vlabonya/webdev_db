FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
        default-mysql-client \
        libzip-dev \
        zip \
        libonig-dev \
        libxml2-dev \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*
