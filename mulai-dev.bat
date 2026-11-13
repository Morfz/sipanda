@echo off
title SIPANDA - Peluncur Dev
cd /d "%~dp0"
setlocal

echo =====================================================
echo   SIPANDA - Peluncur Lingkungan Pengembangan
echo =====================================================
echo.

:: 1. Periksa PHP
where php >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] PHP tidak ditemukan di PATH.
    echo Pastikan PHP sudah terpasang dan ditambahkan ke PATH.
    echo.
    pause
    exit /b 1
)

:: 2. Periksa Node.js
where node >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Node.js tidak ditemukan di PATH.
    echo Silakan pasang Node.js dari: https://nodejs.org/
    echo.
    pause
    exit /b 1
)

:: 3. Periksa file .env WhatsApp (auto-copy jika belum ada)
if not exist "%~dp0services\whatsapp\.env" (
    if exist "%~dp0services\whatsapp\.env.example" (
        echo [INFO] Membuat file services\whatsapp\.env dari contoh...
        copy "%~dp0services\whatsapp\.env.example" "%~dp0services\whatsapp\.env" >nul
    )
)

:: 4. Periksa node_modules WhatsApp
if not exist "%~dp0services\whatsapp\node_modules" (
    echo [INFO] Memasang dependensi WhatsApp via npm...
    pushd "%~dp0services\whatsapp"
    call npm install
    if %ERRORLEVEL% neq 0 (
        echo [ERROR] Gagal memasang dependensi WhatsApp.
        popd
        pause
        exit /b 1
    )
    popd
    echo.
)

:: 5. Buka Layanan WhatsApp Baileys di jendela terpisah
echo [1/2] Menjalankan WhatsApp Baileys (port 3721)...
start "SIPANDA - Layanan WhatsApp" /D "%~dp0services\whatsapp" "%~dp0services\whatsapp\start-wa.bat"

:: Beri jeda 2 detik agar service WhatsApp siap
timeout /t 2 /nobreak >nul

:: 6. Buka Laravel Dev Server di jendela terpisah
echo [2/2] Menjalankan Laravel Dev Server (port 8000)...
start "SIPANDA - Laravel Dev Server" /D "%~dp0" cmd /k "title SIPANDA - Laravel Dev Server && php artisan serve --host=127.0.0.1 --port=8000"

echo.
echo =====================================================
echo   Kedua layanan sedang berjalan di jendela terpisah:
echo.
echo     * Web SIPANDA (Laravel) : http://127.0.0.1:8000
echo     * Service WhatsApp      : http://127.0.0.1:3721
echo.
echo   Jendela peluncur ini akan tertutup otomatis dalam 3 detik...
echo =====================================================
timeout /t 3 /nobreak >nul
exit
