@echo off
title SIPANDA - Layanan WhatsApp
cd /d "%~dp0"

echo ===================================================
echo  SIPANDA - Layanan Notifikasi WhatsApp
echo ===================================================
echo.

where node >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Node.js tidak ditemukan di sistem ini.
    echo Silakan unduh dan pasang Node.js dari: https://nodejs.org/
    echo.
    pause
    exit /b 1
)

if not exist "node_modules" (
    echo [INFO] Folder node_modules belum ada. Menjalankan instalasi dependensi...
    call npm install
    if %ERRORLEVEL% neq 0 (
        echo [ERROR] Gagal memasang dependensi npm.
        pause
        exit /b 1
    )
)

echo [INFO] Memulai service WhatsApp di port 3721...
echo [INFO] Scan QR Code yang muncul di bawah menggunakan WhatsApp HP:
echo.

node server.js

echo.
echo ===================================================
echo  Service WhatsApp telah berhenti.
echo ===================================================
pause
