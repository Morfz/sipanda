<#
.SYNOPSIS
    Skrip Pemasangan SIPANDA (Jalur B / Skrip Mandiri)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menjalankan pemasangan lengkap aplikasi SIPANDA:
    konfigurasi Apache 2.4, PHP 8.3 ZTS, SQLite WAL, layanan Windows Service,
    Task Scheduler, Windows Firewall, hak akses direktori, dan pintasan desktop.
#>

[CmdletBinding()]
param (
    [string]$AppDir = "",
    [string]$DataDir = "C:\SIPANDA-Data",
    [int]$Port = 0,
    [string]$InstitutionName = "Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin",
    [string]$AdminPassword = "",
    [switch]$IsUpgrade,
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"

# Deteksi direktori aplikasi
if ([string]::IsNullOrEmpty($AppDir)) {
    if (Test-Path "$PSScriptRoot\artisan") {
        $AppDir = $PSScriptRoot
    } elseif (Test-Path "$PSScriptRoot\..\..\artisan") {
        $AppDir = (Resolve-Path "$PSScriptRoot\..\..").Path
    } else {
        $AppDir = "C:\SIPANDA"
    }
}

# Deteksi direktori lib
$libDir = "$PSScriptRoot\lib"
if (!(Test-Path "$libDir\Common.ps1")) {
    $libDir = "$AppDir\deploy\windows\lib"
}
if (!(Test-Path "$libDir\Common.ps1")) {
    $libDir = "$AppDir\tools\lib"
}

if (!(Test-Path "$libDir\Common.ps1")) {
    throw "Pustaka instalasi tidak ditemukan di '$libDir'. Pastikan folder 'lib' disertakan bersama skrip."
}

. "$libDir\Common.ps1"
. "$libDir\Lifecycle.ps1"

$logFile = "$DataDir\logs\pasang.log"

try {
    if (-not $DryRun) {
        Assert-IsAdmin
        # Buka blokir tanda unduhan Windows (Mark of the Web / Zone.Identifier) agar tidak diblokir Smart App Control
        Get-ChildItem -Path $AppDir -Recurse -ErrorAction SilentlyContinue | Unblock-File -ErrorAction SilentlyContinue
    }

    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "             PEMASANGAN SISTEM SIPANDA (JALUR B / SKRIP MANDIRI)               " -ForegroundColor Yellow
    Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    " -ForegroundColor Cyan
    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "Direktori Aplikasi : $AppDir"
    Write-Host "Direktori Data     : $DataDir"
    Write-Host "Berkas Catatan Log : $logFile"
    Write-Host ""

    # Jika bukan upgrade dan password admin belum diberikan, minta input interaktif
    if (-not $IsUpgrade -and [string]::IsNullOrEmpty($AdminPassword) -and (-not $DryRun)) {
        Write-Host "Masukkan kata sandi awal untuk akun Super Administrator (admin@sipanda.local):" -ForegroundColor Yellow
        Write-Host "(Karakter ditampilkan secara jelas agar Anda dapat memeriksa ketikan sebelum menekan Enter)" -ForegroundColor Gray
        $rawPass = Read-Host "Kata Sandi"
        $AdminPassword = if ($rawPass) { $rawPass.Trim() } else { "" }

        if ([string]::IsNullOrEmpty($AdminPassword) -or $AdminPassword.Length -lt 8) {
            Write-Host "Kata sandi kosong atau kurang dari 8 karakter. Menggunakan sandi default: 'PasswordSIPANDA2026!'" -ForegroundColor Yellow
            $AdminPassword = "PasswordSIPANDA2026!"
        }
    }

    Install-SipandaApp -AppDir $AppDir `
                      -DataDir $DataDir `
                      -Port $Port `
                      -InstitutionName $InstitutionName `
                      -AdminPassword $AdminPassword `
                      -IsUpgrade:$IsUpgrade `
                      -DryRun:$DryRun `
                      -LogFile $logFile

    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "            PEMASANGAN SIPANDA TELAH BERHASIL DILAKSANAKAN!                     " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Layanan Windows Service SIPANDA-Web telah aktif di latar belakang."
    $displayPort = if ($Port -gt 0) { $Port } else { 80 }
    $appUrl = Get-AppUrl -Port $displayPort
    Write-Host "Buka peramban dan akses aplikasi di: $appUrl"
    Write-Host "Petunjuk lengkap alamat tersimpan di Desktop: ALAMAT-SIPANDA.txt"
    Write-Host "================================================================================" -ForegroundColor Green
    exit 0
} catch {
    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "              PROSES PEMASANGAN SIPANDA MENGALAMI KEGAGALAN!                    " -ForegroundColor Red
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "Pesan Galat : $($_.Exception.Message)" -ForegroundColor Yellow
    Write-Host "Catatan Log : $logFile"
    Write-Host "================================================================================" -ForegroundColor Red
    exit 1
}
