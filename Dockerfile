# Base Image: PHP 8.2 with Apache
FROM php:8.2-apache

# Metadata
LABEL maintainer="SMK NEGERI FYJ Channel"
LABEL description="Sistem Generator Daftar Hadir & Berita Acara Ujian (DHBA) Resmi Format A4"

# Set non-interactive mode for apt
ENV DEBIAN_FRONTEND=noninteractive

# Install system dependencies and PHP build requirements
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libsqlite3-dev \
    sqlite3 \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Configure & Install required PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo_sqlite \
        zip \
        mbstring

# Enable Apache modules
RUN a2enmod rewrite headers

# PHP custom configuration for exam file & photo uploads
RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 64M'; \
        echo 'memory_limit = 256M'; \
        echo 'max_execution_time = 300'; \
        echo 'date.timezone = Asia/Makassar'; \
    } > /usr/local/etc/php/conf.d/custom.ini

# Set working directory
WORKDIR /var/www/html

# Copy application source code
COPY . /var/www/html/

# Create necessary directories and configure permissions
RUN mkdir -p /var/www/html/storage/absensi \
             /var/www/html/storage/berita-acara \
             /var/www/html/storage/pakta-integritas \
             /var/www/html/storage/uploads/kegiatan \
             /var/www/html/storage/uploads/logo \
             /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/database \
    && chmod -R 775 /var/www/html/storage /var/www/html/database

# Expose HTTP port
EXPOSE 80

# Default command
CMD ["apache2-foreground"]
