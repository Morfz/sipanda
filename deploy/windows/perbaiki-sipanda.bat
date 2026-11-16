@echo off
setlocal EnableDelayedExpansion
title SIPANDA — Perbaiki Sistem Mandiri

:: 1. Periksa Hak Administrator & Elevasi Otomatis
net session >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [INFO] Meminta hak administrator untuk perbaikan sistem SIPANDA...
    powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "Start-Process cmd.exe -ArgumentList '/c \"\"%~f0\"\" %*' -Verb RunAs"
    exit /b
)

:: 2. Masuk ke direktori skrip
cd /d "%~dp0"

color 0A
echo ===============================================================================
echo                PERBAIKI SISTEM SIPANDA MANDIRI (SELF-HEAL)
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Sedang memeriksa layanan, basis data, ruang penyimpanan, dan konektivitas...
echo Harap tunggu...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0perbaiki-sipanda.ps1"

echo.
pause
