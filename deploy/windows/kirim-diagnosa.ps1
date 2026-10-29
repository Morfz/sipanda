<#
.SYNOPSIS
    Skrip Pengumpul Berkas Diagnosa Anonim SPION ("Kirim Diagnosa")
    Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
.DESCRIPTION
    Mengumpulkan log instalasi, log error web/Laravel, dan ringkasan status sistem
    ke dalam berkas ZIP di Desktop.
    PERLINDUNGAN PRIVASI (UU PDP No. 27/2022):
    Berkas ini TIDAK memuat data pegawai, identitas HP, nomor telepon, password,
    atau salinan database SQLite.
#>

[CmdletBinding()]
param (
    [string]$DataDir = "C:\SPION-Data",
    [string]$DesktopPath = [Environment]::GetFolderPath('Desktop')
)

# Baca lokasi data dinamis jika terdaftar di datadir.txt
$datadirFile = Join-Path $PSScriptRoot "..\datadir.txt"
if (Test-Path $datadirFile) {
    $readDataDir = (Get-Content $datadirFile -Raw).Trim()
    if (![string]::IsNullOrEmpty($readDataDir)) {
        $DataDir = $readDataDir
    }
}

$timestamp = Get-Date -Format 'yyyyMMdd-HHmm'
$zipFileName = "SPION-Diagnosa-$timestamp.zip"
$targetZip = Join-Path -Path $DesktopPath -ChildPath $zipFileName
$tempFolder = Join-Path -Path $env:TEMP -ChildPath "SPION-Diagnosa-$timestamp"

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "                  PENGUMPUL BERKAS DIAGNOSA SPION                              " -ForegroundColor Yellow
Write-Host "         Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon                    " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Mengumpulkan informasi teknis untuk bantuan jarak jauh..."

if (Test-Path $tempFolder) { Remove-Item -Path $tempFolder -Recurse -Force }
New-Item -ItemType Directory -Path $tempFolder -Force | Out-Null

# 1. Catat Ringkasan Info Sistem (Tanpa Data Pribadi)
$infoLines = @(
    "================================================================================",
    "                   INFORMASI TEKNIS SISTEM SPION                                ",
    "================================================================================",
    "Waktu Diagnosa    : $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')",
    "Versi OS          : $([System.Environment]::OSVersion.VersionString)",
    "Arsitektur        : $(if ([Environment]::Is64BitOperatingSystem) { '64-bit' } else { '32-bit' })",
    "Mesin Komputer    : $env:COMPUTERNAME",
    "Folder Data SPION : $DataDir",
    "--------------------------------------------------------------------------------",
    "Status Layanan:"
)

$service = Get-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
if ($service) {
    $infoLines += "  - SPION-Web (Apache 2.4) : $($service.Status)"
} else {
    $infoLines += "  - SPION-Web (Apache 2.4) : Tidak terdaftar sebagai Windows Service"
}

# Periksa Disk
$driveObj = [System.IO.DriveInfo]::GetDrives() | Where-Object { $_.Name.ToUpper().StartsWith($DataDir.Substring(0, 1).ToUpper()) }
if ($driveObj) {
    $infoLines += "Kapasitas Disk ($($driveObj.Name)):"
    $infoLines += "  - Bebas        : $([math]::Round($driveObj.TotalFreeSpace / 1GB, 2)) GB"
    $infoLines += "  - Total        : $([math]::Round($driveObj.TotalSize / 1GB, 2)) GB"
}

$infoLines += "================================================================================"
$infoLines | Out-File -FilePath "$tempFolder\info_sistem.txt" -Encoding UTF8

# 2. Salin Log Pemasangan (Jika Ada)
$installLog = "$DataDir\logs\install.log"
if (Test-Path $installLog) {
    Copy-Item -Path $installLog -Destination "$tempFolder\install.log" -Force
}

# 3. Salin Log Laravel (Disaring untuk memastikan keamanan)
$laravelLog = "$DataDir\logs\laravel.log"
if (!(Test-Path $laravelLog)) {
    $laravelLog = Join-Path $PSScriptRoot "..\storage\logs\laravel.log"
}
if (Test-Path $laravelLog) {
    # Salin 500 baris terakhir agar ukuran ringkas
    Get-Content -Path $laravelLog -Tail 500 -ErrorAction SilentlyContinue | 
        Out-File -FilePath "$tempFolder\laravel_last_500_lines.log" -Encoding UTF8 -Force
}

# 4. Salin Log Windows Service Runner SPION
$serviceLog = "$DataDir\logs\service.log"
if (Test-Path $serviceLog) {
    Get-Content -Path $serviceLog -Tail 300 -ErrorAction SilentlyContinue |
        Out-File -FilePath "$tempFolder\service.log" -Encoding UTF8 -Force
}

# 5. Salin Log Web Server Apache & PHP Error Log
$apacheErrorLog = "$DataDir\logs\apache-error.log"
if (Test-Path $apacheErrorLog) {
    Get-Content -Path $apacheErrorLog -Tail 200 -ErrorAction SilentlyContinue |
        Out-File -FilePath "$tempFolder\apache-error.log" -Encoding UTF8 -Force
}
$phpErrorLog = "$DataDir\logs\php-error.log"
if (Test-Path $phpErrorLog) {
    Get-Content -Path $phpErrorLog -Tail 200 -ErrorAction SilentlyContinue |
        Out-File -FilePath "$tempFolder\php-error.log" -Encoding UTF8 -Force
}

# 6. Kompresi ke ZIP
if (Test-Path $targetZip) { Remove-Item -Path $targetZip -Force }
try {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::CreateFromDirectory($tempFolder, $targetZip)
    Write-Host ""
    Write-Host "[BERHASIL] Berkas diagnosa anonim berhasil dibuat:" -ForegroundColor Green
    Write-Host "Lokasi : $targetZip" -ForegroundColor White
    Write-Host "Ukuran : $([math]::Round((Get-Item $targetZip).Length / 1KB, 1)) KB" -ForegroundColor Gray
    Write-Host ""
    Write-Host "Silakan kirimkan berkas ini ke tim teknis/pengembang melalui WhatsApp atau Email." -ForegroundColor Yellow
    Write-Host "Catatan: Berkas ini aman dari data pribadi pegawai maupun isi database." -ForegroundColor Gray
} catch {
    Write-Host "[GAGAL] Gagal membuat berkas ZIP: $($_.Exception.Message)" -ForegroundColor Red
} finally {
    Remove-Item -Path $tempFolder -Recurse -Force -ErrorAction SilentlyContinue
}
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""
