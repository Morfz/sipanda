@echo off
title SIPANDA — Kirim Berkas Diagnosa
color 0E
echo ===============================================================================
echo                PENGUMPUL BERKAS DIAGNOSA SISTEM SIPANDA
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Sedang mengumpulkan berkas catatan teknis (tanpa data pribadi/database)...
echo Harap tunggu sebentar...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0kirim-diagnosa.ps1"

echo.
pause
