@echo off
title SIPANDA - Hentikan Layanan Dev
cd /d "%~dp0"

echo =====================================================
echo   SIPANDA - Menghentikan Layanan Pengembangan
echo =====================================================
echo.

echo [1/2] Menghentikan Laravel Dev Server (port 8000)...
powershell -NoProfile -Command "$conn = Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue; if ($conn) { $pids = $conn.OwningProcess | Select-Object -Unique; foreach ($p in $pids) { Stop-Process -Id $p -Force -ErrorAction SilentlyContinue }; Write-Host 'Laravel Dev Server berhasil dihentikan.' -ForegroundColor Green } else { Write-Host 'Laravel tidak sedang berjalan.' -ForegroundColor Yellow }"

echo [2/2] Menghentikan Layanan WhatsApp (port 3721)...
powershell -NoProfile -Command "$conn = Get-NetTCPConnection -LocalPort 3721 -ErrorAction SilentlyContinue; if ($conn) { $pids = $conn.OwningProcess | Select-Object -Unique; foreach ($p in $pids) { Stop-Process -Id $p -Force -ErrorAction SilentlyContinue }; Write-Host 'Layanan WhatsApp berhasil dihentikan.' -ForegroundColor Green } else { Write-Host 'Layanan WhatsApp tidak sedang berjalan.' -ForegroundColor Yellow }"

echo.
echo =====================================================
echo   Semua layanan pengembangan telah dihentikan.
echo =====================================================
timeout /t 2 /nobreak >nul
exit
