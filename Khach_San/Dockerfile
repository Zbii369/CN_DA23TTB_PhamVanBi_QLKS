FROM php:8.2-apache

# Cài đặt PHP extensions cần thiết cho MySQL
RUN docker-php-ext-install pdo_mysql mysqli

# Bật mod_rewrite cho Apache
RUN a2enmod rewrite

WORKDIR /var/www/html

# Copy mã nguồn vào container
COPY . /var/www/html

# Tạo thư mục uploads và logs nếu chưa có và cấp quyền ghi cho Apache
RUN mkdir -p /var/www/html/uploads /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs

EXPOSE 80
