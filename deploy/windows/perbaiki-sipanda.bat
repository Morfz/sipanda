@echo off
title SIPANDA — Perbaiki Sistem Mandiri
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
