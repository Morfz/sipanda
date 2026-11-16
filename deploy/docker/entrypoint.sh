#!/bin/sh
set -e

# ===============================================================================
# SIPANDA Docker Entrypoint Script
# ===============================================================================

echo "==> Memulai SIPANDA Container di Lapas Narkotika Kelas IIA Banjarmasin..."

# 1. Siapkan file .env jika belum ada
if [ ! -f /var/www/html/.env ]; then
    echo "==> Membuat berkas .env dari .env.example..."
    cp /var/www/html/.env.example /var/www/html/.env
fi

# 2. Pastikan file database SQLite ada
if [ ! -f /var/www/html/database/database.sqlite ]; then
    echo "==> Membuat berkas database.sqlite..."
    touch /var/www/html/database/database.sqlite
    chmod 666 /var/www/html/database/database.sqlite
fi

# 3. Generate APP_KEY jika belum terisi
if ! grep -q "APP_KEY=base64:" /var/www/html/.env; then
    echo "==> Menghasilkan kunci aplikasi (APP_KEY)..."
    php artisan key:generate --force
fi

# 4. Jalankan migrasi database otomatis
echo "==> Menjalankan migrasi database SQLite (mode WAL)..."
php artisan migrate --force

# 5. Jalankan perintah container utama
exec "$@"
