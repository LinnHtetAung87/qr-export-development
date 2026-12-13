# Use official PHP image with Apache
FROM php:8.2-apache

# Set working directory
WORKDIR /var/www/html

# Install required PHP extensions
RUN apt-get update && apt-get install -y \
    zip unzip git curl libpng-dev libonig-dev libxml2-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy Laravel application files
COPY . .

# Burmese font for PDF output (DomPDF embeds it via @font-face)
RUN mkdir -p public/fonts \
    && curl -sL -o public/fonts/NotoSansMyanmar-Regular.ttf https://github.com/googlefonts/noto-fonts/raw/main/hinted/ttf/NotoSansMyanmar/NotoSansMyanmar-Regular.ttf \
    && curl -sL -o public/fonts/NotoSansMyanmar-Bold.ttf https://github.com/googlefonts/noto-fonts/raw/main/hinted/ttf/NotoSansMyanmar/NotoSansMyanmar-Bold.ttf

# Install Laravel dependencies
RUN composer config policy.advisories.block false \
    && composer update mpdf/mpdf --with-dependencies --no-dev --optimize-autoloader --no-interaction

# Set permissions for Laravel storage
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Set Apache to use Laravel public directory
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf
# Enable mod_rewrite (needed for Laravel routes)
RUN a2enmod rewrite

# Allow .htaccess overrides
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
RUN cat /etc/apache2/sites-available/000-default.conf
# Expose port 80
EXPOSE 80

# Entrypoint: create .env, generate APP_KEY, migrate SQLite, then start Apache
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Start Apache (via entrypoint)
CMD ["docker-entrypoint.sh"]
