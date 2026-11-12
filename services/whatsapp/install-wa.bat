@echo off
title SIPANDA - Pemasangan Dependensi WhatsApp
cd /d "%~dp0"

echo ===================================================
echo  SIPANDA - Pemasangan Dependensi WhatsApp
echo ===================================================
echo.

where node >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Node.js tidak ditemukan.
    echo Silakan unduh dan pasang Node.js dari: https://nodejs.org/
    echo.
    pause
    exit /b 1
)

echo [INFO] Menginstal dependensi npm...
call npm install
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Instalasi npm gagal.
    pause
    exit /b 1
)

echo.
echo ===================================================
echo  Instalasi selesai!
echo  Sekarang Anda dapat menjalankan: start-wa.bat
echo ===================================================
pause
