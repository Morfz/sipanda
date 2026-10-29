@echo off
title SPION — Kirim Berkas Diagnosa
color 0E
echo ===============================================================================
echo                 PENGUMPUL BERKAS DIAGNOSA SISTEM SPION
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
echo ===============================================================================
echo.
echo Sedang mengumpulkan berkas catatan teknis (tanpa data pribadi/database)...
echo Harap tunggu sebentar...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0kirim-diagnosa.ps1"

echo.
pause
