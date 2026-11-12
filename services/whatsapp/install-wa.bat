@echo off
chcp 65001 >nul
echo ============================================
echo  SIPANDA WhatsApp Service — Pemasangan
echo ============================================
echo.

:: Periksa Node.js
where node >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Node.js tidak ditemukan. Unduh dari https://nodejs.org/
    pause
    exit /b 1
)
for /f "tokens=*" %%v in ('node --version') do set NODE_VER=%%v
echo [OK] Node.js %NODE_VER% ditemukan

:: Periksa npm
where npm >nul 2>&1
if errorlevel 1 (
    echo [ERROR] npm tidak ditemukan.
    pause
    exit /b 1
)

echo.
echo [INFO] Menginstal dependensi npm...
cd /d "%~dp0"
npm install --omit=dev
if errorlevel 1 (
    echo [ERROR] Instalasi npm gagal.
    pause
    exit /b 1
)

echo.
echo ============================================
echo  Instalasi selesai!
echo.
echo  Langkah selanjutnya:
echo  1. Jalankan: start-wa.bat
echo  2. Scan QR Code yang muncul di terminal
echo     menggunakan WhatsApp di HP petugas/admin
echo  3. Setelah terhubung, konfigurasi nomor
echo     grup di halaman Pengaturan SIPANDA
echo ============================================
pause
