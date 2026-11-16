# ===============================================================================
# SIPANDA — Sistem Pengawasan Internal Handphone
# Dockerfile Jalur D (Cadangan)
# Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
# ===============================================================================

FROM php:8.3-cli-alpine

# Pasang dependensi sistem & pustaka ekstensi PHP
RUN apk add --no-cache \
    curl \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    sqlite-dev \
    icu-dev \
    oniguruma-dev \
    tzdata \
    su-exec

# Konfigurasi & pasang ekstensi PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_sqlite \
        pdo_mysql \
        gd \
        zip \
        intl \
        mbstring \
        bcmath \
        pcntl \
        opcache

# Salin Composer dari image resmi
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Atur zona waktu
ENV TZ=Asia/Makassar
RUN cp /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

WORKDIR /var/www/html

# Salin seluruh berkas aplikasi
COPY . /var/www/html

# Izin folder penyimpanan & database (keamanan terisolasi, hindari 777)
RUN mkdir -p /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

# Salin entrypoint script
COPY deploy/docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
