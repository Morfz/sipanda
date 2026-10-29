<#
.SYNOPSIS
    Skrip Kompilasi Pemasang Offline Windows SPION
    Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
.DESCRIPTION
    Menyiapkan bundel aplikasi lengkap, dependensi runtime PHP, berkas konfigurasi,
    dan mengompilasinya menjadi satu berkas instalasi offline (.exe) menggunakan Inno Setup.
#>

[CmdletBinding()]
param (
    [string]$Version = "1.0.0",
    [string]$InnoCompiler = "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe"
)

$ErrorActionPreference = "Stop"

$scriptDir = $PSScriptRoot
$projectRoot = (Resolve-Path "$scriptDir\..\..").Path
$bundleDir = "$scriptDir\bundle"
$outputDir = "$scriptDir\Output"

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "             MEMULAI PROSES BUILD PEMASANG WINDOWS OFFLINE SPION                " -ForegroundColor Yellow
Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon                    " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "Versi Target : v$Version"
Write-Host "Project Root : $projectRoot"
Write-Host "Bundle Dir   : $bundleDir"
Write-Host "Output Dir   : $outputDir"
Write-Host ""

# 1. Cek Ketersediaan Inno Setup Compiler (ISCC.exe)
if (!(Test-Path $InnoCompiler)) {
    # Cek lokasi alternatif di Program Files
    $altInno = "C:\Program Files (x86)\Inno Setup 6\ISCC.exe"
    if (Test-Path $altInno) {
        $InnoCompiler = $altInno
    } else {
        throw "Inno Setup Compiler (ISCC.exe) tidak ditemukan di '$InnoCompiler'. Harap instal Inno Setup 6 terlebih dahulu."
    }
}
Write-Host "[1/5] Inno Setup terverifikasi: $InnoCompiler" -ForegroundColor Green

# 2. Siapkan Folder Bundle
Write-Host "[2/5] Menyiapkan struktur berkas bundel..." -ForegroundColor Cyan
if (Test-Path $bundleDir) {
    Remove-Item -Path $bundleDir -Recurse -Force
}
New-Item -ItemType Directory -Path $bundleDir -Force | Out-Null
New-Item -ItemType Directory -Path $outputDir -Force | Out-Null

# 3. Salin Berkas Aplikasi Inti (Kecualikan .git, cache, node_modules)
Write-Host "[3/5] Menyalin berkas aplikasi Laravel 11..." -ForegroundColor Cyan
$excludeItems = @('.git', 'node_modules', 'tests', 'temp_laravel', 'deploy', '.phpunit.cache')
$sourceItems = Get-ChildItem -Path $projectRoot -Force | Where-Object { $excludeItems -notcontains $_.Name }

foreach ($item in $sourceItems) {
    Copy-Item -Path $item.FullName -Destination "$bundleDir\" -Recurse -Force
}

# Pastikan .env awal di bundel diturunkan dari .env.example
if (Test-Path "$bundleDir\.env.example") {
    Copy-Item -Path "$bundleDir\.env.example" -Destination "$bundleDir\.env" -Force
}

# 4. Bundel Runtime PHP Portabel ke dalam bundle/php
Write-Host "[4/5] Membundel runtime PHP 8.3 & WinSW service wrapper..." -ForegroundColor Cyan
$phpSourceDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"
$phpDestDir = "$bundleDir\php"

if (Test-Path $phpSourceDir) {
    New-Item -ItemType Directory -Path $phpDestDir -Force | Out-Null
    Copy-Item -Path "$phpSourceDir\*" -Destination $phpDestDir -Recurse -Force
} else {
    Write-Warning "Direktori sumber PHP WinGet tidak ditemukan. Memastikan php.exe global tersedia."
}

# Siapkan Service Wrapper (Native C# Windows Service)
if (Test-Path "$scriptDir\spion-service.exe") {
    Copy-Item -Path "$scriptDir\spion-service.exe" -Destination "$bundleDir\spion-service.exe" -Force
} else {
    # Kompilasi spion-service.exe jika belum ada
    $csc = "C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe"
    $src = "$scriptDir\src\SpionService.cs"
    if ((Test-Path $csc) -and (Test-Path $src)) {
        & $csc /nologo /target:exe "/out:$bundleDir\spion-service.exe" /r:System.ServiceProcess.dll "$src"
    }
}
Copy-Item -Path "$scriptDir\spion-service.xml" -Destination "$bundleDir\spion-service.xml" -Force

# 5. Kompilasi Installer Inno Setup
Write-Host "[5/5] Mengompilasi installer dengan Inno Setup..." -ForegroundColor Cyan
$issPath = "$scriptDir\spion-setup.iss"

& "$InnoCompiler" "/DMyAppVersion=$Version" "/O$outputDir" "$issPath"

$installerPath = "$outputDir\SPION-Setup-v$Version.exe"
if (Test-Path $installerPath) {
    $sha256 = (Get-FileHash -Path $installerPath -Algorithm SHA256).Hash
    $fileSizeMB = [math]::Round((Get-Item $installerPath).Length / 1MB, 2)

    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "                PEMASANG BERHASIL DIBUAT (BUILD SUCCESSFUL)!                    " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Lokasi Installer : $installerPath" -ForegroundColor White
    Write-Host "Ukuran Berkas    : $fileSizeMB MB" -ForegroundColor White
    Write-Host "Checksum SHA-256 : $sha256" -ForegroundColor Yellow
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host ""
    Write-Host "Simpan nilai Checksum di atas pada berkas panduan serah terima untuk verifikasi integritas berkas oleh klien." -ForegroundColor White
} else {
    throw "Gagal menemukan berkas installer yang dihasilkan di '$installerPath'."
}
