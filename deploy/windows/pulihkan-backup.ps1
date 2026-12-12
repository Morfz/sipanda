# ===============================================================================
# SIPANDA — Skrip Pemulihan Basis Data Mandiri dari Cadangan (Restore)
# Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
# ===============================================================================

[CmdletBinding()]
param (
    [string]$BackupFile = ""
)

$ErrorActionPreference = "Continue"

Write-Host "===========================================================" -ForegroundColor Yellow
Write-Host " PEMULIHAN BASIS DATA SIPANDA DARI CADANGAN (RESTORE)" -ForegroundColor Yellow
Write-Host " Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin" -ForegroundColor Yellow
Write-Host "===========================================================" -ForegroundColor Yellow
Write-Host ""

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

# Deteksi direktori aplikasi (apakah terpasang di {app}\tools atau berjalan dari repo deploy\windows)
$AppDir = $null
if (Test-Path (Join-Path $ScriptDir "..\artisan")) {
    # Terpasang di {app}\tools\
    $AppDir = (Resolve-Path (Join-Path $ScriptDir "..")).Path
} elseif (Test-Path (Join-Path $ScriptDir "..\..\artisan")) {
    # Berjalan dari folder repositori deploy\windows\
    $AppDir = (Resolve-Path (Join-Path $ScriptDir "..\..")).Path
} else {
    $AppDir = (Resolve-Path (Join-Path $ScriptDir "..")).Path
}

# Deteksi runtime PHP (utamakan PHP terbundel)
$PhpExe = "php.exe"
if (Test-Path (Join-Path $AppDir "php\php.exe")) {
    $PhpExe = Join-Path $AppDir "php\php.exe"
} elseif (Test-Path (Join-Path $ScriptDir "..\php\php.exe")) {
    $PhpExe = (Resolve-Path (Join-Path $ScriptDir "..\php\php.exe")).Path
} elseif (Get-Command php -ErrorAction SilentlyContinue) {
    $PhpExe = (Get-Command php).Source
}

# Deteksi lokasi folder data dari datadir.txt atau default
$DataDir = "C:\SIPANDA-Data"
$datadirFile = Join-Path $AppDir "datadir.txt"
if (Test-Path $datadirFile) {
    $readDataDir = (Get-Content $datadirFile -Raw).Trim()
    if (![string]::IsNullOrEmpty($readDataDir)) {
        $DataDir = $readDataDir
    }
} elseif (!(Test-Path $DataDir) -and (Test-Path "C:\SPION-Data")) {
    $DataDir = "C:\SPION-Data"
}

# Kumpulkan berkas cadangan (*.zip) dari kedua lokasi: <AppDir>\storage\app\backups dan <DataDir>\backups
$candidateDirs = @(
    (Join-Path $AppDir "storage\app\backups"),
    (Join-Path $DataDir "backups")
) | Where-Object { Test-Path $_ }

if ($candidateDirs.Count -eq 0) {
    Write-Host "[X] Folder cadangan data tidak ditemukan di $AppDir\storage\app\backups maupun $DataDir\backups" -ForegroundColor Red
    exit 1
}

$ZipFiles = @($candidateDirs |
    ForEach-Object { Get-ChildItem -Path $_ -Filter "*.zip" -ErrorAction SilentlyContinue } |
    Sort-Object FullName -Unique |
    Sort-Object LastWriteTime -Descending)

if ($ZipFiles.Count -eq 0) {
    Write-Host "[!] Tidak ditemukan berkas cadangan (*.zip) di folder: $($candidateDirs -join ', ')" -ForegroundColor Red
    Write-Host "    Silakan tempatkan berkas cadangan SIPANDA (.zip) di folder tersebut lalu ulangi." -ForegroundColor Yellow
    exit 1
}

$SelectedFile = $BackupFile
if ([string]::IsNullOrWhiteSpace($SelectedFile)) {
    Write-Host "Daftar berkas cadangan yang tersedia:" -ForegroundColor Cyan
    for ($i = 0; $i -lt $ZipFiles.Count; $i++) {
        $file = $ZipFiles[$i]
        $sizeKB = [Math]::Round($file.Length / 1KB, 1)
        Write-Host " [$($i+1)] $($file.Name) ($sizeKB KB - $($file.LastWriteTime.ToString('yyyy-MM-dd HH:mm:ss')))" -ForegroundColor White
    }
    Write-Host ""
    $choice = Read-Host "Pilih nomor cadangan yang ingin dipulihkan (1-$($ZipFiles.Count)) atau tekan Enter untuk batal"
    
    if ([string]::IsNullOrWhiteSpace($choice)) {
        Write-Host "Pemulihan dibatalkan." -ForegroundColor Gray
        exit 0
    }

    $idx = 0
    if ([int]::TryParse($choice, [ref]$idx) -and $idx -ge 1 -and $idx -le $ZipFiles.Count) {
        $SelectedFile = $ZipFiles[$idx - 1].FullName
    } else {
        Write-Host "[X] Pilihan tidak valid." -ForegroundColor Red
        exit 1
    }
}

Write-Host ""
Write-Host "PERINGATAN: Anda akan memulihkan data SIPANDA dari berkas:" -ForegroundColor Yellow
Write-Host ">> $SelectedFile" -ForegroundColor Cyan
Write-Host "Seluruh transaksi setelah waktu pembuatan berkas cadangan ini akan ditimpa." -ForegroundColor Yellow
Write-Host ""
$confirm = Read-Host "Ketik 'YA' (huruf besar) untuk melanjutkan pemulihan"

if ($confirm -ne "YA") {
    Write-Host "Pemulihan dibatalkan demi keamanan." -ForegroundColor Gray
    exit 0
}

Write-Host ""
Write-Host "[1/3] Menghentikan sementara layanan web untuk melepas kunci berkas..." -ForegroundColor Cyan
try {
    Stop-Service -Name "SIPANDA-Web" -ErrorAction SilentlyContinue
    Stop-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    Stop-Service -Name "SipandaService" -ErrorAction SilentlyContinue
    Stop-Service -Name "SpionService" -ErrorAction SilentlyContinue
    Write-Host "  [OK] Layanan dihentikan sementara." -ForegroundColor Green
} catch {
    Write-Host "  [INFO] Layanan tidak terdaftar atau sudah berhenti." -ForegroundColor Gray
}

Write-Host "[2/3] Menjalankan perintah pemulihan basis data..." -ForegroundColor Cyan
Push-Location $AppDir
$restoreExit = 1

try {
    & $PhpExe artisan sipanda:restore $SelectedFile --force
    $restoreExit = $LASTEXITCODE
} finally {
    Pop-Location
}

Write-Host "[3/3] Memulai kembali layanan SIPANDA..." -ForegroundColor Cyan
try {
    Start-Service -Name "SIPANDA-Web" -ErrorAction SilentlyContinue
    Start-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    Start-Service -Name "SipandaService" -ErrorAction SilentlyContinue
    Start-Service -Name "SpionService" -ErrorAction SilentlyContinue
    Write-Host "  [OK] Layanan berhasil dihidupkan kembali." -ForegroundColor Green
} catch {
    Write-Host "  [INFO] Layanan dapat dimulai manual dari Services.msc." -ForegroundColor Gray
}

if ($restoreExit -ne 0) {
    Write-Host ""
    Write-Host "===========================================================" -ForegroundColor Red
    Write-Host " [GAGAL] PEMULIHAN BASIS DATA GAGAL (Kode keluar: $restoreExit)" -ForegroundColor Red
    Write-Host "===========================================================" -ForegroundColor Red
    exit $restoreExit
}

Write-Host ""
Write-Host "===========================================================" -ForegroundColor Green
Write-Host " PEMULIHAN BASIS DATA SIPANDA SELESAI DENGAN SUKSES!" -ForegroundColor Green
Write-Host "===========================================================" -ForegroundColor Green
Write-Host "Silakan buka kembali aplikasi SIPANDA di peramban web." -ForegroundColor White
