<#
.SYNOPSIS
    Skrip Pembaruan SIPANDA (In-Place Upgrade)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menjalankan pembaruan sistem di tempat:
    - Membuat cadangan database otomatis sebelum pembaruan (pre-upgrade backup)
    - Menghentikan layanan Windows Service
    - Menarik kode terbaru dari Git (bila Git clone) atau memvalidasi berkas baru (bila ZIP)
    - Menjalankan migrasi database dengan proteksi rollback otomatis
    - Membersihkan cache dan menyalakan kembali layanan
#>

[CmdletBinding()]
param (
    [string]$AppDir = "",
    [string]$DataDir = "",
    [switch]$FromGit,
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

# Deteksi direktori data
if ([string]::IsNullOrEmpty($DataDir)) {
    $datadirFile = "$AppDir\datadir.txt"
    if (Test-Path $datadirFile) {
        $DataDir = (Get-Content $datadirFile -Raw).Trim()
    }
    if ([string]::IsNullOrEmpty($DataDir)) {
        $DataDir = "C:\SIPANDA-Data"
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
    throw "Pustaka instalasi tidak ditemukan di '$libDir'."
}

. "$libDir\Common.ps1"
. "$libDir\Lifecycle.ps1"

$logFile = "$DataDir\logs\perbarui.log"

try {
    if (-not $DryRun) {
        Assert-IsAdmin
    }

    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "                PEMBARUAN SISTEM SIPANDA (IN-PLACE UPGRADE)                    " -ForegroundColor Yellow
    Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    " -ForegroundColor Cyan
    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "Direktori Aplikasi : $AppDir"
    Write-Host "Direktori Data     : $DataDir"
    Write-Host "Berkas Catatan Log : $logFile"
    Write-Host ""

    Update-SipandaApp -AppDir $AppDir `
                     -DataDir $DataDir `
                     -FromGit:$FromGit `
                     -DryRun:$DryRun `
                     -LogFile $logFile

    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "             PEMBARUAN SIPANDA TELAH BERHASIL DISELESAIKAN!                     " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Layanan web telah aktif kembali dengan versi program terbaru."
    Write-Host "Data dan riwayat pengawasan tetap aman dan utuh di $DataDir."
    Write-Host "================================================================================" -ForegroundColor Green
    exit 0
} catch {
    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "              PROSES PEMBARUAN SIPANDA MENGALAMI KEGAGALAN!                     " -ForegroundColor Red
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "Pesan Galat : $($_.Exception.Message)" -ForegroundColor Yellow
    Write-Host "Catatan Log : $logFile"
    Write-Host "================================================================================" -ForegroundColor Red
    exit 1
}
