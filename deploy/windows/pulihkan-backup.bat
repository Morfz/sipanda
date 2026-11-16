@echo off
title SIPANDA — Pemulihan Basis Data dari Cadangan
color 0E
echo ===============================================================================
echo            PEMULIHAN BASIS DATA SIPANDA DARI CADANGAN (RESTORE)
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Membuka wizard pemulihan data SIPANDA...
echo Harap tunggu...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0pulihkan-backup.ps1"

echo.
pause
