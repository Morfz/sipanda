<#
.SYNOPSIS
    Skrip Pencopotan SIPANDA (Data-Safe Uninstallation)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Mencopot layanan Windows Service, tugas terjadwal, aturan firewall, dan pintasan desktop.
    Secara default mempertahankan seluruh berkas database dan riwayat log di folder data.
#>

[CmdletBinding()]
param (
    [string]$AppDir = "",
    [string]$DataDir = "",
    [switch]$KeepData,
    [switch]$PurgeData,
    [switch]$Force,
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

$logFile = "$DataDir\logs\hapus.log"

try {
    if (-not $DryRun) {
        Assert-IsAdmin
    }

    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "               PENGHAPUSAN SISTEM SIPANDA (UNINSTALLATION)                      " -ForegroundColor Yellow
    Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    " -ForegroundColor Cyan
    Write-Host "================================================================================" -ForegroundColor Cyan
    Write-Host "Direktori Aplikasi : $AppDir"
    Write-Host "Direktori Data     : $DataDir"
    Write-Host ""

    $shouldKeepData = $true
    if ($PurgeData) {
        $shouldKeepData = $false
    } elseif (-not $Force -and -not $KeepData -and [System.Environment]::UserInteractive) {
        Write-Host "PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA:" -ForegroundColor Yellow
        Write-Host "Apakah Anda ingin TETAP MEMPERTAHANKAN seluruh basis data dan riwayat log di '$DataDir'?"
        $response = Read-Host "[Y] Ya, pertahankan data (Direkomendasikan) / [T] Tidak, hapus permanen"
        if ($response -match "^[Tt]$") {
            Write-Host "PERINGATAN: Anda memilih untuk menghapus data operasional secara permanen!" -ForegroundColor Red
            $confirm = Read-Host "Ketik 'HAPUS' untuk mengonfirmasi penghapusan seluruh data di $DataDir"
            if ($confirm -eq "HAPUS") {
                $shouldKeepData = $false
            } else {
                Write-Host "Konfirmasi batal. Data operasional akan tetap dipertahankan." -ForegroundColor Green
                $shouldKeepData = $true
            }
        } else {
            $shouldKeepData = $true
        }
    }

    Uninstall-SipandaApp -AppDir $AppDir `
                        -DataDir $DataDir `
                        -KeepData $shouldKeepData `
                        -DryRun:$DryRun `
                        -LogFile $logFile

    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "            PENGHAPUSAN SIPANDA TELAH BERHASIL DISELESAIKAN!                    " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Layanan Windows Service dan tugas terjadwal telah dinonaktifkan."
    if ($shouldKeepData) {
        Write-Host "Data operasional di '$DataDir' tetap AMAN dan TIDAK DIHAPUS."
    }
    Write-Host "================================================================================" -ForegroundColor Green
    exit 0
} catch {
    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "              PROSES PENGHAPUSAN SIPANDA MENGALAMI KEGAGALAN!                   " -ForegroundColor Red
    Write-Host "================================================================================" -ForegroundColor Red
    Write-Host "Pesan Galat : $($_.Exception.Message)" -ForegroundColor Yellow
    Write-Host "================================================================================" -ForegroundColor Red
    exit 1
}
