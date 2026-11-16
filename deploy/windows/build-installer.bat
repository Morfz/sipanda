@echo off
title SIPANDA — Build Installer Offline
color 0B
echo ===============================================================================
echo              BUILD PEMASANG WINDOWS OFFLINE SIPANDA (INNO SETUP)
echo              Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Menjalankan skrip PowerShell untuk kompilasi installer...
echo Harap tunggu beberapa saat...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0build-installer.ps1"
set BUILD_EXIT=%ERRORLEVEL%

echo.
if %BUILD_EXIT% equ 0 (
    echo [SELESAI] Installer SIPANDA berhasil dibuat di folder: deploy\windows\Output\
) else (
    echo [GAGAL] Terjadi kesalahan dalam proses build installer.
)
echo.
pause
exit /b %BUILD_EXIT%
