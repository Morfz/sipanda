<#
.SYNOPSIS
    Skrip Kompilasi Pemasang Offline Windows SIPANDA
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyiapkan bundel aplikasi lengkap, Apache 2.4 (VS16 Win64), runtime PHP 8.3 ZTS,
    berkas konfigurasi produksi, dan mengompilasinya menjadi satu berkas instalasi offline (.exe).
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
$vendorDir = "$scriptDir\vendor"

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "            MEMULAI PROSES BUILD PEMASANG WINDOWS OFFLINE SIPANDA               " -ForegroundColor Yellow
Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "Versi Target : v$Version"
Write-Host "Project Root : $projectRoot"
Write-Host "Bundle Dir   : $bundleDir"
Write-Host "Output Dir   : $outputDir"
Write-Host ""

# 1. Cek Ketersediaan Inno Setup Compiler (ISCC.exe)
if (!(Test-Path $InnoCompiler)) {
    $altInno = "C:\Program Files (x86)\Inno Setup 6\ISCC.exe"
    if (Test-Path $altInno) {
        $InnoCompiler = $altInno
    } else {
        throw "Inno Setup Compiler (ISCC.exe) tidak ditemukan di '$InnoCompiler'. Harap instal Inno Setup 6 terlebih dahulu."
    }
}
Write-Host "[1/6] Inno Setup terverifikasi: $InnoCompiler" -ForegroundColor Green

# 2. Siapkan Folder Bundle
Write-Host "[2/6] Menyiapkan struktur berkas bundel..." -ForegroundColor Cyan
if (Test-Path $bundleDir) {
    Remove-Item -Path $bundleDir -Recurse -Force
}
New-Item -ItemType Directory -Path $bundleDir -Force | Out-Null
New-Item -ItemType Directory -Path $outputDir -Force | Out-Null

# 3. Salin Berkas Aplikasi Inti (Kecualikan .git, cache, node_modules)
Write-Host "[3/6] Menyalin berkas aplikasi Laravel 13..." -ForegroundColor Cyan
$excludeItems = @('.git', 'node_modules', 'tests', 'temp_laravel', 'deploy', '.phpunit.cache')
$sourceItems = Get-ChildItem -Path $projectRoot -Force | Where-Object { $excludeItems -notcontains $_.Name }

foreach ($item in $sourceItems) {
    Copy-Item -Path $item.FullName -Destination $bundleDir -Recurse -Force
}

# 3b. Pastikan build produksi memakai composer install --no-dev --optimize-autoloader
if (!(Get-Command composer -ErrorAction SilentlyContinue)) {
    throw "Composer CLI tidak ditemukan di PATH sistem. Build installer produksi SIPANDA mewajibkan Composer untuk mengeksekusi 'composer install --no-dev --optimize-autoloader'."
}

Write-Host "Menjalankan composer install --no-dev --optimize-autoloader pada direktori bundel..." -ForegroundColor Cyan
& composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --working-dir="$bundleDir"
if ($LASTEXITCODE -ne 0) {
    throw "Eksekusi 'composer install --no-dev' pada direktori bundel gagal dengan exit code $LASTEXITCODE."
}

# Verifikasi 1: installed.json tidak memuat paket dev (phpunit, pest, mockery, fakerphp)
$installedJsonPath = "$bundleDir\vendor\composer\installed.json"
if (!(Test-Path $installedJsonPath)) {
    throw "Berkas verifikasi '$installedJsonPath' tidak ditemukan setelah composer install."
}
$installedJsonContent = Get-Content $installedJsonPath -Raw
$devPackagesToCheck = @('phpunit/phpunit', 'pestphp/pest', 'mockery/mockery', 'fakerphp/faker')
foreach ($devPkg in $devPackagesToCheck) {
    if ($installedJsonContent -match [regex]::Escape($devPkg)) {
        throw "Verifikasi bundel produksi gagal: paket pengujian dev '$devPkg' masih terdaftar di '$installedJsonPath'."
    }
}
Write-Host "[OK] Terverifikasi: installed.json bersih dari seluruh paket dev/pengujian." -ForegroundColor Green

# Verifikasi 2: php artisan --version dan /up berhasil di folder bundel
$phpCli = if (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } else { "php" }
$artisanVersion = & $phpCli "$bundleDir\artisan" --version
if ($LASTEXITCODE -ne 0 -or !($artisanVersion -match "Laravel Framework")) {
    throw "Verifikasi bundel produksi gagal: 'php artisan --version' gagal dieksekusi di '$bundleDir'. Output: $artisanVersion"
}
Write-Host "[OK] Terverifikasi: $artisanVersion di folder bundel." -ForegroundColor Green

$testUpFile = "$bundleDir\verify_up.php"
$verifyPhpLines = @(
    "<?php",
    "require __DIR__ . '/vendor/autoload.php';",
    "`$app = require __DIR__ . '/bootstrap/app.php';",
    "ob_start();",
    "`$app->handleRequest(Illuminate\Http\Request::create('/up'));",
    "`$out = ob_get_clean();",
    "if (str_contains(`$out, 'Application up')) {",
    "    echo 'HEALTH_CHECK_OK';",
    "} else {",
    "    exit(1);",
    "}"
)
[System.IO.File]::WriteAllLines($testUpFile, $verifyPhpLines)

$healthCheckResult = & $phpCli $testUpFile
Remove-Item $testUpFile -Force -ErrorAction SilentlyContinue
if ($LASTEXITCODE -ne 0 -or !($healthCheckResult -match "HEALTH_CHECK_OK")) {
    throw "Verifikasi bundel produksi gagal: endpoint health check /up gagal dieksekusi di folder bundel."
}
Write-Host "[OK] Terverifikasi: Endpoint health check /up merespons dengan status Application up di folder bundel." -ForegroundColor Green

# Daftar Hash SHA-256 Resmi Komponen Vendor Pihak Ketiga (Rujukan docs/BUILD.md)
$vendorExpectedHashes = @{
    "httpd-2.4.57-win64-VS16.zip" = "210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2"
}

function Assert-VendorFileHash([string]$filePath, [string]$expectedHash) {
    if (!(Test-Path $filePath)) {
        throw "Berkas vendor '$filePath' tidak ditemukan."
    }
    $leaf = Split-Path $filePath -Leaf
    $actualHash = (Get-FileHash -Path $filePath -Algorithm SHA256).Hash.ToUpper()
    if ($actualHash -ne $expectedHash.ToUpper()) {
        throw "Integritas berkas vendor '$leaf' TIDAK VALID!`n  Diharapkan (docs/BUILD.md) : $($expectedHash.ToUpper())`n  Ditemukan di sistem         : $actualHash`nProses build dihentikan demi keamanan rantai pasok (supply-chain integrity)."
    }
    Write-Host "[OK] Verifikasi SHA-256 vendor lolos: $leaf ($actualHash)" -ForegroundColor Green
}

# 4. Bundel Apache 2.4 (VS16 Win64) ke dalam bundle/apache
Write-Host "[4/6] Memverifikasi integritas SHA-256 & membundel Apache httpd 2.4 (Win64 VS16)..." -ForegroundColor Cyan
$apacheZip = "$vendorDir\httpd-2.4.57-win64-VS16.zip"
if (!(Test-Path $apacheZip)) {
    throw "Berkas zip Apache tidak ditemukan di '$apacheZip'. Harap letakkan berkas Apache 2.4 VS16 Win64 di direktori '$vendorDir'."
}
Assert-VendorFileHash -filePath $apacheZip -expectedHash $vendorExpectedHashes["httpd-2.4.57-win64-VS16.zip"]

Add-Type -AssemblyName System.IO.Compression.FileSystem
$tempApacheExtract = "$bundleDir\temp_apache"
[System.IO.Compression.ZipFile]::ExtractToDirectory($apacheZip, $tempApacheExtract)

$apacheSourceDir = "$tempApacheExtract\Apache24"
$apacheDestDir = "$bundleDir\apache"

if (Test-Path $apacheSourceDir) {
    Move-Item -Path $apacheSourceDir -Destination $apacheDestDir -Force
    Remove-Item -Path $tempApacheExtract -Recurse -Force
} else {
    throw "Folder Apache24 tidak ditemukan di dalam arsip $apacheZip."
}

# Salin template httpd.conf ke dalam konfigurasi Apache
Copy-Item -Path "$scriptDir\conf\httpd.conf.template" -Destination "$apacheDestDir\conf\httpd.conf.template" -Force

# 5. Bundel Runtime PHP 8.3 ZTS ke dalam bundle/php
Write-Host "[5/6] Membundel runtime PHP 8.3 ZTS & modul mod_php..." -ForegroundColor Cyan
$phpSourceDir = $null
$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if ($phpCmd -and (Test-Path $phpCmd.Source)) {
    $phpSourceDir = Split-Path -Parent $phpCmd.Source
}
if (!$phpSourceDir -or !(Test-Path "$phpSourceDir\php.exe")) {
    $wingetDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"
    if (Test-Path "$wingetDir\php.exe") {
        $phpSourceDir = $wingetDir
    } elseif (Test-Path "C:\php\php.exe") {
        $phpSourceDir = "C:\php"
    }
}

$phpDestDir = "$bundleDir\php"
if ($phpSourceDir -and (Test-Path $phpSourceDir)) {
    New-Item -ItemType Directory -Path $phpDestDir -Force | Out-Null
    Copy-Item -Path "$phpSourceDir\*" -Destination $phpDestDir -Recurse -Force
} else {
    Write-Warning "Direktori sumber PHP tidak ditemukan. Pastikan php.exe tersedia."
}

# Pastikan modul php8apache2_4.dll tersedia
if (!(Test-Path "$phpDestDir\php8apache2_4.dll")) {
    Write-Warning "Modul php8apache2_4.dll tidak ditemukan di '$phpDestDir'. Pastikan build PHP adalah ZTS."
}

# Terapkan berkas php.ini produksi
Copy-Item -Path "$scriptDir\conf\php.ini-production" -Destination "$phpDestDir\php.ini" -Force

# Konfigurasi .env awal produksi
if (Test-Path "$bundleDir\.env.example") {
    Copy-Item -Path "$bundleDir\.env.example" -Destination "$bundleDir\.env" -Force
    $envContent = Get-Content "$bundleDir\.env" -Raw
    $envContent = $envContent -replace 'APP_ENV=local', 'APP_ENV=production'
    $envContent = $envContent -replace 'APP_DEBUG=true', 'APP_DEBUG=false'
    [IO.File]::WriteAllText("$bundleDir\.env", $envContent)
}

# Generate APP_KEY awal jika php tersedia
$bundledPhp = "$phpDestDir\php.exe"
if (!(Test-Path $bundledPhp) -and (Get-Command php -ErrorAction SilentlyContinue)) {
    $bundledPhp = (Get-Command php).Source
}
if (Test-Path $bundledPhp) {
    & $bundledPhp "$bundleDir\artisan" key:generate --force | Out-Null
}

# 6. Kompilasi Installer Inno Setup
Write-Host "[6/6] Mengompilasi installer dengan Inno Setup..." -ForegroundColor Cyan
$issPath = if (Test-Path "$scriptDir\sipanda-setup.iss") { "$scriptDir\sipanda-setup.iss" } else { "$scriptDir\spion-setup.iss" }

& "$InnoCompiler" "/DMyAppVersion=$Version" "/O$outputDir" "$issPath"
if ($LASTEXITCODE -ne 0) {
    throw "Kompilasi Inno Setup gagal dengan exit code $LASTEXITCODE."
}

$installerPath = "$outputDir\SIPANDA-Setup-v$Version.exe"
if (!(Test-Path $installerPath)) {
    $installerPath = "$outputDir\SPION-Setup-v$Version.exe"
}

if (Test-Path $installerPath) {
    $sha256 = (Get-FileHash -Path $installerPath -Algorithm SHA256).Hash
    $sizeMB = [math]::Round((Get-Item $installerPath).Length / 1MB, 2)
    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "             BUILD PEMASANG SIPANDA BERHASIL DISELESAIKAN!                      " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Lokasi Berkas : $installerPath" -ForegroundColor White
    Write-Host "Ukuran Berkas : $sizeMB MB" -ForegroundColor White
    Write-Host "SHA-256 Hash  : $sha256" -ForegroundColor Yellow
    Write-Host "================================================================================" -ForegroundColor Green
} else {
    throw "Gagal menghasilkan berkas installer di '$installerPath'."
}
