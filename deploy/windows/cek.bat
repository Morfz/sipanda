@echo off
setlocal EnableDelayedExpansion
title SIPANDA - Pemeriksaan Kelayakan Sistem

:: 1. Periksa Hak Administrator & Elevasi Otomatis
net session >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [INFO] Meminta hak administrator untuk pemeriksaan prasyarat...
    powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "Start-Process cmd.exe -ArgumentList '/c \"\"%~f0\"\" %*' -Verb RunAs"
    exit /b
)

:: 2. Masuk ke direktori skrip
cd /d "%~dp0"

echo ===================================================================
echo            PEMERIKSAAN KELAYAKAN SISTEM SIPANDA (CEK)             
echo         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin         
echo ===================================================================
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0cek.ps1" %*
set SCRIPT_EXIT=%ERRORLEVEL%

if %SCRIPT_EXIT% neq 0 (
    echo.
    echo ===================================================================
    echo [GALAT] Pemeriksaan kelayakan sistem mengalami kendala.
    echo Kode Galat : %SCRIPT_EXIT%
    echo ===================================================================
    pause
    exit /b %SCRIPT_EXIT%
)

echo.
pause
exit /b 0
