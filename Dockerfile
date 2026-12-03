FROM php:8.2-apache

# Instalar dependencias para PostgreSQL y optimización de imágenes (GD con WebP/JPEG/PNG)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo pdo_pgsql gd \
    && rm -rf /var/lib/apt/lists/*

# Habilitar módulos de Apache necesarios
RUN a2enmod rewrite headers

# Copiar el proyecto al servidor Apache (respetando .dockerignore)
COPY . /var/www/html/

# Asegurar permisos para el fallback de uploads locales
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80
