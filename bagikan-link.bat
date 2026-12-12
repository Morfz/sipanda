@echo off
title SIPANDA - Bagikan Link Online (Cloudflare Tunnel)
cd /d "%~dp0"

echo ===============================================================================
echo            SIPANDA - PELUNCUR LINK ONLINE (CLOUDFLARE TUNNEL)
echo          Lapas Kelas II Banjarmasin
echo ===============================================================================
echo.
echo Menghubungkan aplikasi SIPANDA ke Cloudflare Tunnel...
echo Mohon tunggu beberapa detik...
echo.

set "TUNNEL_SCRIPT="
if exist "%~dp0tools\lib\Tunnel.ps1" (
    set "TUNNEL_SCRIPT=%~dp0tools\lib\Tunnel.ps1"
) else if exist "%~dp0deploy\windows\lib\Tunnel.ps1" (
    set "TUNNEL_SCRIPT=%~dp0deploy\windows\lib\Tunnel.ps1"
)

if "%TUNNEL_SCRIPT%"=="" (
    echo [GAGAL] Skrip Tunnel.ps1 tidak ditemukan di folder instalasi.
    pause
    exit /b 1
)

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%TUNNEL_SCRIPT%" %*

echo.
echo Layanan Cloudflare Tunnel telah dihentikan.
pause
