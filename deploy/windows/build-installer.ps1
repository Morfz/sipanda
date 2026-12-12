<#
.SYNOPSIS
    Skrip Kompilasi Pemasang Offline Windows SIPANDA
    Lapas Kelas II Banjarmasin
.DESCRIPTION
    Menyiapkan bundel aplikasi lengkap, Apache 2.4 (VS16 Win64), runtime PHP 8.3 ZTS,
    berkas konfigurasi produksi, dan mengompilasinya menjadi satu berkas instalasi offline (.exe).
#>

[CmdletBinding()]
param (
    [string]$Version = "1.4.3",
    [string]$InnoCompiler = "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe"
)

$ErrorActionPreference = "Stop"

$scriptDir = $PSScriptRoot
. "$scriptDir\lib\Common.ps1"
$projectRoot = (Resolve-Path "$scriptDir\..\..").Path
$bundleDir = "$scriptDir\bundle"
$outputDir = "$scriptDir\Output"
$vendorDir = "$scriptDir\vendor"

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "            MEMULAI PROSES BUILD PEMASANG WINDOWS OFFLINE SIPANDA               " -ForegroundColor Yellow
Write-Host "         Lapas Kelas II Banjarmasin                    " -ForegroundColor Cyan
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
$excludeItems = @('.git', '.env', 'node_modules', 'tests', 'temp_laravel', 'deploy', '.phpunit.cache')
$sourceItems = Get-ChildItem -Path $projectRoot -Force | Where-Object { $excludeItems -notcontains $_.Name }

foreach ($item in $sourceItems) {
    Copy-Item -Path $item.FullName -Destination $bundleDir -Recurse -Force
}

# 3a. Bersihkan data runtime / sesi dev & rahasia lokal agar bundel installer bersih
Remove-Item -Path "$bundleDir\.env" -Force -ErrorAction SilentlyContinue
Remove-Item -Path "$bundleDir\services\whatsapp\.env" -Force -ErrorAction SilentlyContinue
Remove-Item -Path "$bundleDir\services\whatsapp\auth_state" -Recurse -Force -ErrorAction SilentlyContinue
Get-ChildItem -Path "$bundleDir\services\whatsapp" -Filter "wa-service.log*" -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
Get-ChildItem -Path "$bundleDir\database" -Filter "*.sqlite*" -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
Get-ChildItem -Path "$bundleDir\storage\app" -Force -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -ne '.gitignore' } |
    Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
foreach ($emptyAppDir in @('backups', 'private', 'public')) {
    New-Item -ItemType Directory -Path "$bundleDir\storage\app\$emptyAppDir" -Force | Out-Null
}
foreach ($cleanDir in @('storage\logs', 'storage\framework\sessions', 'storage\framework\cache\data', 'storage\framework\views', 'bootstrap\cache')) {
    Get-ChildItem -Path "$bundleDir\$cleanDir" -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -ne '.gitignore' } |
        Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
}
Assert-NoSecretsInPath -Path $bundleDir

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
$phpCli = if (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } else { "php" }
$checkInstalledFile = "$bundleDir\check_installed.php"
[System.IO.File]::WriteAllLines($checkInstalledFile, @(
    '<?php',
    '$d = json_decode(file_get_contents($argv[1]), true);',
    'foreach (($d["packages"] ?? []) as $p) { echo ($p["name"] ?? "") . "\n"; }'
))
$installedPackageNames = & $phpCli $checkInstalledFile "$installedJsonPath"
$checkExit = $LASTEXITCODE
Remove-Item $checkInstalledFile -Force -ErrorAction SilentlyContinue
if ($checkExit -ne 0) {
    throw "Gagal membaca berkas verifikasi '$installedJsonPath'."
}
$devPackagesToCheck = @('phpunit/phpunit', 'pestphp/pest', 'mockery/mockery', 'fakerphp/faker')
foreach ($devPkg in $devPackagesToCheck) {
    if ($installedPackageNames -contains $devPkg) {
        throw "Verifikasi bundel produksi gagal: paket pengujian dev '$devPkg' masih terpasang di '$installedJsonPath'."
    }
}
Write-Host "[OK] Terverifikasi: installed.json bersih dari seluruh paket dev/pengujian." -ForegroundColor Green

# Verifikasi 2: php artisan --version dan /up berhasil di folder bundel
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
    Get-ChildItem -Path $phpDestDir -Filter "*.db" -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
} else {
    Write-Warning "Direktori sumber PHP tidak ditemukan. Pastikan php.exe tersedia."
}

# Pastikan modul php8apache2_4.dll tersedia
if (!(Test-Path "$phpDestDir\php8apache2_4.dll")) {
    Write-Warning "Modul php8apache2_4.dll tidak ditemukan di '$phpDestDir'. Pastikan build PHP adalah ZTS."
}

# Terapkan berkas php.ini produksi (berkas .env produksi dibuat di target oleh Configure-LaravelEnv)
Copy-Item -Path "$scriptDir\conf\php.ini-production" -Destination "$phpDestDir\php.ini" -Force

# 5b. Kompilasi Panel Kontrol SIPANDA native (.NET Framework 4.8 WPF + ikon kustom)
$panelCs = "$scriptDir\src\SipandaPanel.cs"
$panelManifest = "$scriptDir\src\panel.manifest"
$panelIcon = "$projectRoot\public\favicon.ico"
$panelExe = "$scriptDir\SIPANDA-Panel.exe"
$cscExe = "C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe"
if ((Test-Path $panelCs) -and (Test-Path $cscExe)) {
    Write-Host "[5b/6] Mengompilasi Panel Kontrol SIPANDA (WPF native + ikon kustom)..." -ForegroundColor Cyan
    $fx = "C:\Windows\Microsoft.NET\Framework64\v4.0.30319"
    $verInfoCs = Join-Path $env:TEMP "SipandaPanelVersion_$([Guid]::NewGuid().ToString('N')).cs"
    try {
        [System.IO.File]::WriteAllText($verInfoCs, "[assembly: System.Reflection.AssemblyInformationalVersion(`"$Version`")]", [System.Text.Encoding]::ASCII)
        & $cscExe /nologo /target:winexe /optimize+ /platform:anycpu "/win32icon:$panelIcon" "/win32manifest:$panelManifest" "/out:$panelExe" `
            "/r:$fx\WPF\PresentationFramework.dll" "/r:$fx\WPF\PresentationCore.dll" "/r:$fx\WPF\WindowsBase.dll" "/r:$fx\System.Xaml.dll" `
            "/r:$fx\System.Windows.Forms.dll" "/r:$fx\System.Drawing.dll" "/r:$fx\System.ServiceProcess.dll" "/r:$fx\System.Management.dll" "/r:$fx\System.Web.Extensions.dll" `
            $panelCs $verInfoCs
        if ($LASTEXITCODE -ne 0) {
            throw "Kompilasi SIPANDA-Panel.exe gagal dengan exit code $LASTEXITCODE."
        }
    } finally {
        Remove-Item $verInfoCs -Force -ErrorAction SilentlyContinue
    }
    Write-Host "[OK] Panel Kontrol terkompilasi: $panelExe" -ForegroundColor Green
}

# 6. Kompilasi Installer Inno Setup
Write-Host "[6/6] Mengompilasi installer dengan Inno Setup..." -ForegroundColor Cyan
$issPath = "$scriptDir\sipanda-setup.iss"

& "$InnoCompiler" "/DMyAppVersion=$Version" "/O$outputDir" "$issPath"
if ($LASTEXITCODE -ne 0) {
    throw "Kompilasi Inno Setup gagal dengan exit code $LASTEXITCODE."
}

$installerPath = "$outputDir\SIPANDA-Setup-v$Version.exe"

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
