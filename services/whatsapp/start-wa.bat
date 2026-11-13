@echo off
title SIPANDA - Layanan WhatsApp
cd /d "%~dp0"

echo ===================================================
echo  SIPANDA - Layanan Notifikasi WhatsApp
echo ===================================================
echo.

:: 1. Deteksi Node.js (Prioritas: PATH sistem, lalu bin\node.exe lokal, lalu C:\SIPANDA)
set "NODE_CMD="
where node >nul 2>&1
if %ERRORLEVEL% equ 0 (
    set "NODE_CMD=node"
) else if exist "%~dp0bin\node.exe" (
    set "NODE_CMD=%~dp0bin\node.exe"
    echo [INFO] Menggunakan Node.js Portable dari folder bin.
) else if exist "%~dp0..\..\node\node.exe" (
    set "NODE_CMD=%~dp0..\..\node\node.exe"
    echo [INFO] Menggunakan Node.js Portable dari folder node.
) else if exist "C:\SIPANDA\node\node.exe" (
    set "NODE_CMD=C:\SIPANDA\node\node.exe"
    echo [INFO] Menggunakan Node.js dari C:\SIPANDA\node.
)

if "%NODE_CMD%"=="" (
    echo [ERROR] Node.js tidak ditemukan di sistem ini.
    echo Silakan unduh dan pasang Node.js dari: https://nodejs.org/
    echo Atau letakkan file node.exe di folder: %~dp0bin\node.exe
    echo.
    pause
    exit /b 1
)

:: 2. Periksa dependensi node_modules
if not exist "%~dp0node_modules" (
    echo [INFO] Folder node_modules belum ada. Menjalankan instalasi dependensi...
    where npm >nul 2>&1
    if %ERRORLEVEL% equ 0 (
        call npm install
    ) else (
        echo [ERROR] npm tidak ditemukan untuk memasang dependensi.
        echo Silakan pasang Node.js lengkap dengan npm.
        pause
        exit /b 1
    )
    if %ERRORLEVEL% neq 0 (
        echo [ERROR] Gagal memasang dependensi npm.
        pause
        exit /b 1
    )
)

echo [INFO] Memulai service WhatsApp di port 3721...
echo [INFO] Scan QR Code yang muncul di bawah menggunakan WhatsApp HP:
echo.

"%NODE_CMD%" server.js

echo.
echo ===================================================
echo  Service WhatsApp telah berhenti.
echo ===================================================
pause
