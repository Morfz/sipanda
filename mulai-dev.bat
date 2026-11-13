@echo off
title SIPANDA - Dev Launcher
cd /d "%~dp0"
setlocal

echo =====================================================
echo   SIPANDA - Peluncur Lingkungan Pengembangan
echo =====================================================
echo.

:: ---------- 1. Periksa PHP --------------------------------------------------
where php >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] PHP tidak ditemukan. Pastikan PHP sudah ada di PATH.
    echo.
    pause & exit /b 1
)

:: ---------- 2. Periksa Node.js ----------------------------------------------
where node >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Node.js tidak ditemukan. Unduh dari: https://nodejs.org/
    echo.
    pause & exit /b 1
)

:: ---------- 3. Periksa file .env WA -----------------------------------------
if not exist "%~dp0services\whatsapp\.env" (
    echo [PERINGATAN] File services\whatsapp\.env belum ada.
    echo Salin dari .env.example dan sesuaikan konfigurasi WA terlebih dahulu.
    echo.
    pause & exit /b 1
)

:: ---------- 4. Periksa node_modules WA --------------------------------------
if not exist "%~dp0services\whatsapp\node_modules" (
    echo [INFO] Dependensi WhatsApp belum terpasang. Memasang sekarang...
    echo.
    pushd "%~dp0services\whatsapp"
    call npm install
    if %ERRORLEVEL% neq 0 (
        echo [ERROR] npm install gagal. Periksa koneksi internet.
        popd
        pause & exit /b 1
    )
    popd
    echo.
)

:: ---------- 5. Buka jendela WA Baileys --------------------------------------
echo [1/2] Membuka jendela WhatsApp Baileys (port 3721)...
start "SIPANDA - WhatsApp Baileys" cmd /k "title SIPANDA - WhatsApp Baileys && cd /d \"%~dp0services\whatsapp\" && node server.js"

:: Jeda singkat agar port WA sempat bind sebelum Laravel dimulai
timeout /t 2 /nobreak >nul

:: ---------- 6. Buka jendela Laravel -----------------------------------------
echo [2/2] Membuka jendela Laravel Dev Server (port 8000)...
start "SIPANDA - Laravel" cmd /k "title SIPANDA - Laravel Dev Server && cd /d \"%~dp0\" && php artisan serve --host=127.0.0.1 --port=8000"

:: ---------- 7. Pesan selesai -------------------------------------------------
echo.
echo =====================================================
echo   Dua layanan berjalan di jendela terpisah:
echo.
echo     Laravel  : http://127.0.0.1:8000
echo     WhatsApp : http://127.0.0.1:3721/status
echo.
echo   Tutup jendela ini kapan saja — layanan tetap
echo   berjalan di jendelanya masing-masing.
echo =====================================================
echo.
pause
endlocal
