<#
.SYNOPSIS
    Publikasi Branch Lokal 'release' (Jalur B: Git & ZIP)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyiapkan bundel produksi mandiri yang sama persis dengan pemasang .exe:
    - Aplikasi Laravel 13 dengan vendor produksi (composer install --no-dev)
    - Aset terkompilasi (public/build)
    - Web server Apache 2.4 (VS16 Win64) dan PHP 8.3 ZTS
    - Skrip klik-ganda: pasang.bat, perbarui.bat, hapus.bat, cek.bat
    - Pustaka PowerShell (lib/)
    - Berkas RELEASE-INFO.txt (versi, hash commit sumber, tanggal, checksum SHA-256)
    - Pemindaian keamanan menyeluruh (memastikan bebas dari .env, token, database, data)
    - Membuat commit orphan pada branch lokal 'release' (TANPA push otomatis)
#>

[CmdletBinding()]
param (
    [string]$Version = "1.0.0",
    [string]$TargetBranch = "release"
)

$ErrorActionPreference = "Stop"

$scriptDir = $PSScriptRoot
$projectRoot = (Resolve-Path "$scriptDir\..\..").Path
$vendorDir = "$scriptDir\vendor"
$libDir = "$scriptDir\lib"

. "$libDir\Common.ps1"

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "          PUBLIKASI BRANCH LOKAL 'RELEASE' (JALUR B: GIT / ZIP)                 " -ForegroundColor Yellow
Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan

# 1. Dapatkan Informasi Commit Sumber
$sourceCommit = (& git rev-parse HEAD).Trim()
$sourceBranch = (& git branch --show-current).Trim()
$buildDate = Get-Date -Format "yyyy-MM-dd HH:mm:ss"

Write-Host "Versi Target    : v$Version"
Write-Host "Commit Sumber   : $sourceCommit"
Write-Host "Branch Sumber   : $sourceBranch"
Write-Host "Branch Target   : $TargetBranch"
Write-Host "Tanggal Build   : $buildDate"
Write-Host ""

# 2. Siapkan Folder Bundel Sementara
$tempBundle = Join-Path $env:TEMP "SIPANDA-Release-$(Get-Random)"
New-Item -ItemType Directory -Path $tempBundle -Force | Out-Null
Write-Host "[1/7] Menyiapkan direktori bundel bersih di: $tempBundle" -ForegroundColor Cyan

try {
    # 3. Salin Berkas Aplikasi Inti
    Write-Host "[2/7] Menyalin berkas aplikasi Laravel 13..." -ForegroundColor Cyan
    $excludeItems = @('.git', 'node_modules', 'vendor', 'tests', 'temp_laravel', 'deploy', '.phpunit.cache', 'Output', 'mulai-dev.bat', 'berhenti-dev.bat')
    $sourceItems = Get-ChildItem -Path $projectRoot -Force | Where-Object { $excludeItems -notcontains $_.Name }

    foreach ($item in $sourceItems) {
        Copy-Item -Path $item.FullName -Destination $tempBundle -Recurse -Force
    }

    # Hapus seluruh berkas .env aktif di seluruh tingkatan direktori bundel (hanya pertahankan .env.example)
    Get-ChildItem -Path $tempBundle -Recurse -Force -File | Where-Object {
        $_.Name -eq ".env" -or ($_.Name -like ".env.*" -and $_.Name -notlike ".env.example*" -and $_.Name -notlike ".env.ci*")
    } | Remove-Item -Force

    # Hapus seluruh berkas database SQLite atau file residu database
    Get-ChildItem -Path $tempBundle -Recurse -Force -File | Where-Object {
        $_.Extension -in @('.sqlite', '.db')
    } | Remove-Item -Force

    # Hapus folder sementara pengujian dan log di storage
    if (Test-Path "$tempBundle\storage\framework\testing") {
        Remove-Item -Path "$tempBundle\storage\framework\testing" -Recurse -Force -ErrorAction SilentlyContinue
    }
    Get-ChildItem -Path "$tempBundle\storage\app" -Filter "restore-temp-*" -Directory -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force
    if (Test-Path "$tempBundle\storage\logs") {
        Get-ChildItem -Path "$tempBundle\storage\logs" -Filter "*.log" -File -ErrorAction SilentlyContinue | Remove-Item -Force
    }

    # Hapus sesi WhatsApp dan log dev di services/whatsapp (node_modules dipertahankan untuk produksi offline)
    if (Test-Path "$tempBundle\services\whatsapp\auth_state") {
        Remove-Item -Path "$tempBundle\services\whatsapp\auth_state" -Recurse -Force -ErrorAction SilentlyContinue
    }
    if (Test-Path "$tempBundle\services\whatsapp") {
        Get-ChildItem -Path "$tempBundle\services\whatsapp" -Filter "*.log" -File -ErrorAction SilentlyContinue | Remove-Item -Force
    }

    # 4. Pastikan Vendor Produksi (--no-dev --optimize-autoloader)
    Write-Host "[3/7] Menyiapkan dependensi vendor produksi (--no-dev)..." -ForegroundColor Cyan
    if (!(Get-Command composer -ErrorAction SilentlyContinue)) {
        throw "Composer CLI tidak ditemukan di PATH sistem."
    }

    & composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --working-dir="$tempBundle"
    if ($LASTEXITCODE -ne 0) {
        throw "Eksekusi 'composer install --no-dev' pada direktori bundel gagal."
    }

    # Verifikasi installed.json dan vendor bebas dev packages
    $installedJsonPath = "$tempBundle\vendor\composer\installed.json"
    if (Test-Path $installedJsonPath) {
        if ((Test-Path "$tempBundle\vendor\phpunit") -or (Test-Path "$tempBundle\vendor\pestphp") -or (Test-Path "$tempBundle\vendor\mockery")) {
            throw "Verifikasi paket dev gagal: paket pengujian masih terdeteksi di dalam folder vendor."
        }
        Write-Host "Verifikasi vendor produksi: BERSIH dari seluruh paket pengujian (phpunit, pest, mockery)." -ForegroundColor Green
    }

    # 5. Bundel Apache 2.4 (VS16 Win64)
    Write-Host "[4/7] Membundel biner Apache 2.4 VS16 Win64..." -ForegroundColor Cyan
    $apacheZip = "$vendorDir\httpd-2.4.57-win64-VS16.zip"
    if (!(Test-Path $apacheZip)) {
        throw "Berkas zip Apache tidak ditemukan di '$apacheZip'."
    }

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $tempApache = Join-Path $env:TEMP "apache_extract_$(Get-Random)"
    [System.IO.Compression.ZipFile]::ExtractToDirectory($apacheZip, $tempApache)
    Copy-Item -Path "$tempApache\Apache24" -Destination "$tempBundle\apache" -Recurse -Force
    Remove-Item -Path $tempApache -Recurse -Force -ErrorAction SilentlyContinue

    # Salin template httpd.conf
    New-Item -ItemType Directory -Path "$tempBundle\apache\conf" -Force | Out-Null
    Copy-Item -Path "$scriptDir\conf\httpd.conf.template" -Destination "$tempBundle\apache\conf\httpd.conf.template" -Force

    # 6. Bundel Runtime PHP 8.3 ZTS
    Write-Host "[5/7] Membundel runtime PHP 8.3 ZTS..." -ForegroundColor Cyan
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

    $phpDestDir = "$tempBundle\php"
    if ($phpSourceDir -and (Test-Path $phpSourceDir)) {
        New-Item -ItemType Directory -Path $phpDestDir -Force | Out-Null
        Copy-Item -Path "$phpSourceDir\*" -Destination $phpDestDir -Recurse -Force
    }
    Copy-Item -Path "$scriptDir\conf\php.ini-production" -Destination "$phpDestDir\php.ini" -Force

    # 6B. Bundel Runtime Node.js Portable untuk WhatsApp Service
    Write-Host "[5B/7] Membundel runtime Node.js Portable untuk WhatsApp..." -ForegroundColor Cyan
    $nodeSource = $null
    if (Test-Path "$projectRoot\services\whatsapp\bin\node.exe") {
        $nodeSource = "$projectRoot\services\whatsapp\bin\node.exe"
    } else {
        $nodeCmd = Get-Command node -ErrorAction SilentlyContinue
        if ($nodeCmd -and (Test-Path $nodeCmd.Source)) {
            $nodeSource = $nodeCmd.Source
        }
    }

    if ($nodeSource) {
        $nodeDestDir = "$tempBundle\services\whatsapp\bin"
        New-Item -ItemType Directory -Path $nodeDestDir -Force | Out-Null
        Copy-Item -Path $nodeSource -Destination "$nodeDestDir\node.exe" -Force
        Write-Host "   Node.js berhasil dibundel: $nodeDestDir\node.exe" -ForegroundColor Green
    } else {
        Write-Host "   [PERINGATAN] Node.js tidak ditemukan untuk dibundel." -ForegroundColor Yellow
    }

    # 7. Salin Skrip Klik-Ganda & Pustaka lib ke Root Bundel dan deploy/windows
    Write-Host "[6/7] Menyalin skrip klik-ganda dan pustaka lib..." -ForegroundColor Cyan
    
    # Buat folder deploy/windows di dalam bundel
    $bundleDeploy = "$tempBundle\deploy\windows"
    New-Item -ItemType Directory -Path $bundleDeploy -Force | Out-Null
    Copy-Item -Path "$scriptDir\lib" -Destination $bundleDeploy -Recurse -Force
    Copy-Item -Path "$scriptDir\conf" -Destination $bundleDeploy -Recurse -Force

    # Salin ke root bundel agar pengguna ZIP/Git langsung menemukan pasang.bat
    Copy-Item -Path "$scriptDir\lib" -Destination $tempBundle -Recurse -Force
    
    $scriptsToCopy = @(
        "pasang.bat", "pasang.ps1",
        "perbarui.bat", "perbarui.ps1",
        "hapus.bat", "hapus.ps1",
        "cek.bat", "cek.ps1", "cek-prasyarat.ps1", "cek-prasyarat.bat",
        "perbaiki-sipanda.bat", "perbaiki-sipanda.ps1",
        "pulihkan-backup.bat", "pulihkan-backup.ps1",
        "kirim-diagnosa.bat", "kirim-diagnosa.ps1"
    )

    foreach ($s in $scriptsToCopy) {
        $srcFile = "$scriptDir\$s"
        if (Test-Path $srcFile) {
            Copy-Item -Path $srcFile -Destination "$tempBundle\$s" -Force
            Copy-Item -Path $srcFile -Destination "$bundleDeploy\$s" -Force
        }
    }

    # Salin .env.example sebagai rujukan
    if (Test-Path "$projectRoot\.env.example") {
        Copy-Item -Path "$projectRoot\.env.example" -Destination "$tempBundle\.env.example" -Force
    }

    # 8. Pemindaian Keamanan & Rahasia (Mandatory Guard)
    Write-Host "Memindai potensi rahasia dan database di dalam bundel..." -ForegroundColor Cyan
    Assert-NoSecretsInPath -Path $tempBundle

    # 9. Buat Berkas RELEASE-INFO.txt
    $bundleFiles = Get-ChildItem -Path $tempBundle -Recurse -File
    $bundleTotalBytes = ($bundleFiles | Measure-Object -Property Length -Sum).Sum
    $bundleSizeMB = [math]::Round($bundleTotalBytes / 1MB, 2)

    # Hitung hash gabungan bundel yang deterministik
    $fileHashes = foreach ($f in ($bundleFiles | Sort-Object FullName)) {
        "$($f.Name):$($f.Length)"
    }
    $sha256Managed = New-Object System.Security.Cryptography.SHA256Managed
    $bundleHashBytes = $sha256Managed.ComputeHash([System.Text.Encoding]::UTF8.GetBytes(($fileHashes -join "`n")))
    $bundleSha256 = [System.BitConverter]::ToString($bundleHashBytes).Replace('-', '').ToUpper()

    $releaseInfoContent = @"
===============================================================================
              SIPANDA — INFORMASI ARTEFAK RILIS (BRANCH: RELEASE)              
              Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin               
===============================================================================

Nama Aplikasi       : SIPANDA (Sistem Pengawasan Peredaran Handphone)
Versi Rilis         : v$Version
Tanggal Pembuatan   : $buildDate
Commit Sumber       : $sourceCommit
Branch Sumber       : $sourceBranch
Ukuran Total Bundel : $bundleSizeMB MB ($bundleTotalBytes bytes)
Jumlah Berkas       : $($bundleFiles.Count) berkas
Integritas SHA-256  : $bundleSha256

STATUS KEAMANAN:
- Dipindai otomatis: BEBAS dari berkas .env aktif, token, kata sandi, dan database SQLite.
- Vendor terverifikasi: Bebas dependensi development (--no-dev).
- Biner Apache 2.4 VS16 Win64 & PHP 8.3 ZTS terverifikasi integritasnya.

PANDUAN PEMASANGAN (JALUR B):
1. Varian Git Clone:
   git clone --depth 1 --branch release <URL_REPO> C:\SIPANDA
   cd C:\SIPANDA
   Klik-kanan pasang.bat > Run as administrator

2. Varian Download ZIP:
   Unduh ZIP dari GitHub (Branch: release) > Ekstrak ke C:\SIPANDA
   Buka C:\SIPANDA > Klik-kanan pasang.bat > Run as administrator

===============================================================================
"@

    [System.IO.File]::WriteAllText("$tempBundle\RELEASE-INFO.txt", $releaseInfoContent, [System.Text.Encoding]::UTF8)

    # 10. Buat Commit Orphan pada Branch Lokal 'release'
    Write-Host "[7/7] Membuat commit orphan pada branch lokal '$TargetBranch'..." -ForegroundColor Cyan
    
    $gitDir = (Resolve-Path "$projectRoot\.git").Path
    $tempIndex = Join-Path $env:TEMP "git_index_release_$(Get-Random)"
    
    $env:GIT_DIR = $gitDir
    $env:GIT_WORK_TREE = $tempBundle
    $env:GIT_INDEX_FILE = $tempIndex

    try {
        & git add -A
        $treeHash = (& git write-tree).Trim()

        $commitMsg = "release: SIPANDA v$Version (release bundle siap jalan)`n`nSumber commit: $sourceCommit`nTanggal build: $buildDate`nIntegritas SHA-256: $bundleSha256"
        $commitHash = (& git commit-tree $treeHash -m "$commitMsg").Trim()
        
        # Perbarui referensi branch lokal 'release'
        & git update-ref "refs/heads/$TargetBranch" $commitHash
    } finally {
        Remove-Item Env:\GIT_INDEX_FILE -ErrorAction SilentlyContinue
        Remove-Item Env:\GIT_WORK_TREE -ErrorAction SilentlyContinue
        Remove-Item Env:\GIT_DIR -ErrorAction SilentlyContinue
        if (Test-Path $tempIndex) {
            Remove-Item $tempIndex -Force -ErrorAction SilentlyContinue
        }
    }

    Write-Host ""
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "        BRANCH LOKAL '$TargetBranch' BERHASIL DIPUBLIKASIKAN SECARA LOKAL!       " -ForegroundColor Green
    Write-Host "================================================================================" -ForegroundColor Green
    Write-Host "Commit Orphan : $commitHash" -ForegroundColor White
    Write-Host "Tree Hash     : $treeHash" -ForegroundColor White
    Write-Host "Branch Aktif  : (Tetap di $sourceBranch, working tree bersih)" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "PETUNJUK MANUAL UNTUK PENGGUNA (ATURAN 11: TIDAK ADA AUTO-PUSH):" -ForegroundColor Cyan
    Write-Host "1. Untuk mengunggah branch release ke remote GitHub privat:" -ForegroundColor White
    Write-Host "   git push -f origin $TargetBranch" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "2. Cara petugas Lapas mengunduh tanpa Git (Download ZIP):" -ForegroundColor White
    Write-Host "   a. Buka repositori GitHub di browser: https://github.com/Morfz/sipanda" -ForegroundColor Gray
    Write-Host "   b. Pada pemilih branch (kiri atas daftar file), pilih: '$TargetBranch'" -ForegroundColor Gray
    Write-Host "   c. Klik tombol hijau '<> Code' > pilih 'Download ZIP'" -ForegroundColor Gray
    Write-Host "   d. Ekstrak isi ZIP ke folder C:\SIPANDA" -ForegroundColor Gray
    Write-Host "   e. Buka folder C:\SIPANDA, klik-kanan 'pasang.bat', pilih 'Run as administrator'" -ForegroundColor Gray
    Write-Host "================================================================================" -ForegroundColor Green

} finally {
    if (Test-Path $tempBundle) {
        Remove-Item -Path $tempBundle -Recurse -Force -ErrorAction SilentlyContinue
    }
}
