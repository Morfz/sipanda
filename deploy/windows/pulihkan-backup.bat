@echo off
title SPION — Pemulihan Basis Data dari Cadangan
color 0E
echo ===============================================================================
echo             PEMULIHAN BASIS DATA SPION DARI CADANGAN (RESTORE)
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
echo ===============================================================================
echo.
echo Membuka wizard pemulihan data SPION...
echo Harap tunggu...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0pulihkan-backup.ps1"

echo.
pause
