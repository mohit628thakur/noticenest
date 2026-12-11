FROM php:8.3-apache

# Install MySQL and PostgreSQL PDO extensions for NoticeNest
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo_mysql mysqli pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite and alias /noticenest to document root
RUN a2enmod rewrite alias \
    && echo "Alias /noticenest /var/www/html" > /etc/apache2/conf-available/noticenest.conf \
    && a2enconf noticenest

# Copy application files
COPY . /var/www/html/

# Ensure uploads directory is writable by Apache
RUN mkdir -p /var/www/html/uploads/notices \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Render sets the PORT environment variable dynamically
CMD sh -c "sed -i \"s/80/\${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"
