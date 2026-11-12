@echo off
chcp 65001 >nul
echo ============================================
echo  SIPANDA WhatsApp Service — Mulai
echo ============================================
echo.

cd /d "%~dp0"

:: Buat file .env bila belum ada
if not exist ".env" (
    echo [INFO] Membuat file konfigurasi .env...
    (
        echo WA_PORT=3721
        echo WA_API_KEY=
        echo WA_AUTH_DIR=auth_state
        echo WA_LOG_LEVEL=info
    ) > .env
    echo [INFO] .env dibuat. Edit sesuai kebutuhan lalu jalankan ulang.
)

:: Muat .env ke variabel lingkungan (sederhana — hanya KEY=VALUE)
for /f "usebackq tokens=1,2 delims==" %%A in (".env") do (
    if not "%%A"=="" if not "%%A:~0,1%"=="#" set "%%A=%%B"
)

echo [INFO] Port   : %WA_PORT%
echo [INFO] API Key: %WA_API_KEY%
echo.
echo [INFO] Service dimulai. Tekan Ctrl+C untuk berhenti.
echo [INFO] Scan QR Code yang muncul dengan WhatsApp...
echo.

node server.js
if errorlevel 1 (
    echo.
    echo [ERROR] Service berhenti dengan galat. Periksa wa-service.log
    pause
)
