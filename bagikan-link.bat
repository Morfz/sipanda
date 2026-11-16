@echo off
title SIPANDA - Bagikan Link Online (Cloudflare Tunnel)
cd /d "%~dp0"

echo ===============================================================================
echo            SIPANDA - PELUNCUR LINK ONLINE (CLOUDFLARE TUNNEL)
echo          Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Menghubungkan aplikasi SIPANDA ke Cloudflare Tunnel...
echo Mohon tunggu beberapa detik...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0deploy\windows\lib\Tunnel.ps1"

echo.
echo Layanan Cloudflare Tunnel telah dihentikan.
pause
