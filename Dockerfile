# 1. Usamos la imagen oficial de PHP con Apache
FROM php:8.2-apache

# 2. Instalar curl y utilidades del sistema
# Se usa -y para confirmar automáticamente y se limpia el caché para reducir peso
RUN apt-get update && apt-get install -y \
    curl \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# 3. Habilitar el módulo de reescritura de Apache (muy útil para rutas amigables)
RUN a2enmod rewrite

# 4. Copiar tu código al directorio que Apache usa por defecto
COPY . /var/www/html/

# 5. Configurar los permisos para que Apache pueda leer tus archivos
RUN chown -R www-data:www-data /var/www/html

# 6. Informar que el contenedor usa el puerto 80
EXPOSE 80

# No hace falta poner CMD, la imagen base de php:apache ya sabe que debe iniciar el servidor