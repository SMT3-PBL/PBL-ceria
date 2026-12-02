FROM php:8.2-apache

# Instal ekstensi PostgreSQL untuk koneksi ke Neon
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite (jika memakai .htaccess)
RUN a2enmod rewrite

# Salin semua file proyek ke folder web Apache
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Sesuaikan port Apache dengan environment variable PORT milik Render
CMD sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground