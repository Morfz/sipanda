@echo off
title SIPANDA - Peluncur Dev
cd /d "%~dp0"
setlocal

echo =====================================================
echo   SIPANDA - Peluncur Lingkungan Pengembangan
echo =====================================================
echo.

:: 1. Deteksi PHP (Prioritas: PATH sistem, lalu folder php lokal, lalu C:\SIPANDA)
set "PHP_CMD="
where php >nul 2>&1
if %ERRORLEVEL% equ 0 (
    set "PHP_CMD=php"
) else if exist "%~dp0php\php.exe" (
    set "PHP_CMD=%~dp0php\php.exe"
    set "PATH=%~dp0php;%PATH%"
    echo [INFO] Menggunakan PHP Portable (%~dp0php).
) else if exist "C:\SIPANDA\php\php.exe" (
    set "PHP_CMD=C:\SIPANDA\php\php.exe"
    set "PATH=C:\SIPANDA\php;%PATH%"
    echo [INFO] Menggunakan PHP dari C:\SIPANDA\php.
) else if exist "C:\php\php.exe" (
    set "PHP_CMD=C:\php\php.exe"
    set "PATH=C:\php;%PATH%"
    echo [INFO] Menggunakan PHP dari C:\php.
)

if "%PHP_CMD%"=="" (
    echo [ERROR] PHP tidak ditemukan di PATH sistem maupun folder portable.
    echo Pastikan PHP 8.2+ sudah terpasang atau letakkan folder php di: %~dp0php
    echo.
    pause
    exit /b 1
)

:: 2. Deteksi Node.js (Prioritas: PATH sistem, lalu services\whatsapp\bin, lalu node lokal)
set "NODE_CMD="
where node >nul 2>&1
if %ERRORLEVEL% equ 0 (
    set "NODE_CMD=node"
) else if exist "%~dp0services\whatsapp\bin\node.exe" (
    set "NODE_CMD=%~dp0services\whatsapp\bin\node.exe"
    set "PATH=%~dp0services\whatsapp\bin;%PATH%"
    echo [INFO] Menggunakan Node.js Portable (%~dp0services\whatsapp\bin).
) else if exist "%~dp0node\node.exe" (
    set "NODE_CMD=%~dp0node\node.exe"
    set "PATH=%~dp0node;%PATH%"
    echo [INFO] Menggunakan Node.js Portable (%~dp0node).
) else if exist "C:\SIPANDA\node\node.exe" (
    set "NODE_CMD=C:\SIPANDA\node\node.exe"
    set "PATH=C:\SIPANDA\node;%PATH%"
    echo [INFO] Menggunakan Node.js dari C:\SIPANDA\node.
)

if "%NODE_CMD%"=="" (
    echo [ERROR] Node.js tidak ditemukan di PATH maupun folder portable.
    echo Silakan unduh dan pasang Node.js dari: https://nodejs.org/
    echo Atau letakkan file node.exe di: %~dp0services\whatsapp\bin\node.exe
    echo.
    pause
    exit /b 1
)

:: 3. Periksa konfigurasi dasar Laravel (.env, database, storage)
if not exist "%~dp0.env" (
    if exist "%~dp0.env.example" (
        echo [INFO] Menyiapkan file .env utama dari .env.example...
        copy "%~dp0.env.example" "%~dp0.env" >nul
        call %PHP_CMD% artisan key:generate --force >nul 2>&1
    )
)

if not exist "%~dp0database\database.sqlite" (
    echo [INFO] Menyiapkan database SQLite awal...
    type nul > "%~dp0database\database.sqlite"
    call %PHP_CMD% artisan migrate --seed --force >nul 2>&1
)

if not exist "%~dp0public\storage" (
    call %PHP_CMD% artisan storage:link >nul 2>&1
)

:: 4. Periksa file .env WhatsApp (auto-copy jika belum ada)
if not exist "%~dp0services\whatsapp\.env" (
    if exist "%~dp0services\whatsapp\.env.example" (
        echo [INFO] Membuat file services\whatsapp\.env dari contoh...
        copy "%~dp0services\whatsapp\.env.example" "%~dp0services\whatsapp\.env" >nul
    )
)

:: 5. Periksa node_modules WhatsApp
if not exist "%~dp0services\whatsapp\node_modules" (
    echo [INFO] Dependensi WhatsApp belum ada. Memasang via npm...
    pushd "%~dp0services\whatsapp"
    where npm >nul 2>&1
    if %ERRORLEVEL% equ 0 (
        call npm install
    ) else (
        echo [ERROR] npm tidak ditemukan untuk mengunduh dependensi WhatsApp.
        echo Pastikan koneksi internet aktif dan Node.js lengkap terpasang.
        popd
        pause
        exit /b 1
    )
    if %ERRORLEVEL% neq 0 (
        echo [ERROR] Gagal memasang dependensi WhatsApp.
        popd
        pause
        exit /b 1
    )
    popd
    echo.
)

:: 6. Buka Layanan WhatsApp Baileys di jendela terpisah
echo [1/2] Menjalankan WhatsApp Baileys (port 3721)...
start "SIPANDA - Layanan WhatsApp" /D "%~dp0services\whatsapp" "%~dp0services\whatsapp\start-wa.bat"

:: Beri jeda 2 detik agar service WhatsApp siap
timeout /t 2 /nobreak >nul

:: 7. Buka Laravel Dev Server di jendela terpisah
echo [2/2] Menjalankan Laravel Dev Server (port 8000)...
start "SIPANDA - Laravel Dev Server" /D "%~dp0" cmd /k "title SIPANDA - Laravel Dev Server && %PHP_CMD% artisan serve --host=127.0.0.1 --port=8000"

echo.
echo =====================================================
echo   Kedua layanan sedang berjalan di jendela terpisah:
echo.
echo     * Web SIPANDA (Laravel) : http://127.0.0.1:8000
echo     * Service WhatsApp      : http://127.0.0.1:3721
echo.
echo   Ingin membagikan link ke PC P2U / Ka. KPLP tanpa kabel?
echo   Jalankan file: bagikan-link.bat
echo.
echo   Jendela peluncur ini akan tertutup otomatis dalam 3 detik...
echo =====================================================
timeout /t 3 /nobreak >nul
exit
