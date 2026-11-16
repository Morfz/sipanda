@echo off
title SIPANDA — Pemeriksa Kelayakan Sistem
color 1F
echo ===============================================================================
echo            PEMERIKSA KELAYAKAN SISTEM SIPANDA (MODE --CEK)
echo             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
echo ===============================================================================
echo.
echo Sedang memeriksa kesiapan perangkat keras, sistem operasi, dan jaringan...
echo Harap tunggu sebentar...
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0cek-prasyarat.ps1"
set EXIT_CODE=%ERRORLEVEL%

echo.
echo ===============================================================================
if %EXIT_CODE% equ 0 (
    echo [SELESAI] Pemeriksaan selesai dengan sukses.
    echo Salinan laporan teks telah dibuat di Desktop Anda: LAPORAN-PRASYARAT-SIPANDA.txt
) else (
    echo [PERHATIAN] Ditemukan catatan/hambatan kelayakan pada sistem ini.
    echo Silakan periksa berkas laporan di Desktop: LAPORAN-PRASYARAT-SIPANDA.txt
)
echo ===============================================================================
echo.
pause
exit /b %EXIT_CODE%
