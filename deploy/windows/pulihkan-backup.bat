@echo off
setlocal EnableDelayedExpansion
title SIPANDA — Pemulihan Basis Data dari Cadangan

:: 1. Periksa Hak Administrator & Elevasi Otomatis
net session >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [INFO] Meminta hak administrator untuk pemulihan data SIPANDA...
    powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "Start-Process cmd.exe -ArgumentList '/c \"\"%~f0\"\" %*' -Verb RunAs"
    exit /b
)

:: 2. Masuk ke direktori skrip
cd /d "%~dp0"

color 0E
echo ===============================================================================
echo            PEMULIHAN BASIS DATA SIPANDA DARI CADANGAN (RESTORE)
echo                       Lapas Kelas II Banjarmasin
echo ===============================================================================
echo.
echo Membuka wizard pemulihan data SIPANDA...
echo Harap tunggu...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0pulihkan-backup.ps1" %*

echo.
pause
