# ===============================================================================
# SPION — Skrip Pemulihan Basis Data Mandiri dari Cadangan (Restore)
# Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
# ===============================================================================

[CmdletBinding()]
param (
    [string]$BackupFile = ""
)

$ErrorActionPreference = "Continue"

Write-Host "===========================================================" -ForegroundColor Yellow
Write-Host " PEMULIHAN BASIS DATA SPION DARI CADANGAN (RESTORE)" -ForegroundColor Yellow
Write-Host " Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon" -ForegroundColor Yellow
Write-Host "===========================================================" -ForegroundColor Yellow
Write-Host ""

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ProjectRoot = Resolve-Path (Join-Path $ScriptDir "..\..")

# Deteksi direktori PHP
$PhpExe = "php.exe"
$BundledPhp = Join-Path $ScriptDir "php\php.exe"
if (Test-Path $BundledPhp) {
    $PhpExe = $BundledPhp
}

# Tentukan folder cadangan
$BackupDir = Join-Path $ProjectRoot "storage\app\backups"
if (-not (Test-Path $BackupDir)) {
    Write-Host "[X] Folder cadangan data tidak ditemukan: $BackupDir" -ForegroundColor Red
    exit 1
}

$ZipFiles = Get-ChildItem -Path $BackupDir -Filter "*.zip" | Sort-Object LastWriteTime -Descending

if ($ZipFiles.Count -eq 0) {
    Write-Host "[!] Tidak ditemukan berkas cadangan (*.zip) di folder: $BackupDir" -ForegroundColor Red
    Write-Host "    Silakan tempatkan berkas cadangan SPION di folder tersebut lalu ulangi." -ForegroundColor Yellow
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
Write-Host "PERINGATAN: Anda akan memulihkan data SPION dari berkas:" -ForegroundColor Yellow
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
    Stop-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    Stop-Service -Name "SpionService" -ErrorAction SilentlyContinue
    Write-Host "  [OK] Layanan dihentikan sementara." -ForegroundColor Green
} catch {
    Write-Host "  [INFO] Layanan tidak terdaftar atau sudah berhenti." -ForegroundColor Gray
}

Write-Host "[2/3] Menjalankan perintah pemulihan basis data..." -ForegroundColor Cyan
Set-Location $ProjectRoot

$restoreCmd = "& `"$PhpExe`" artisan spion:restore `"$SelectedFile`" --force"
Invoke-Expression $restoreCmd

Write-Host "[3/3] Memulai kembali layanan SPION..." -ForegroundColor Cyan
try {
    Start-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    Start-Service -Name "SpionService" -ErrorAction SilentlyContinue
    Write-Host "  [OK] Layanan SPION aktif kembali." -ForegroundColor Green
} catch {
    Write-Host "  [INFO] Silakan jalankan layanan SPION secara manual bila diperlukan." -ForegroundColor Gray
}

Write-Host ""
Write-Host "===========================================================" -ForegroundColor Green
Write-Host " PROSES PEMULIHAN SELESAI" -ForegroundColor Green
Write-Host " Sistem SPION siap digunakan kembali." -ForegroundColor Green
Write-Host "===========================================================" -ForegroundColor Green
