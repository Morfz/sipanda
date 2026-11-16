<#
.SYNOPSIS
    SIPANDA - Peluncur Cloudflare Tunnel (Bagikan Link Online)
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menghubungkan aplikasi lokal SIPANDA ke jaringan Cloudflare Tunnel
    sehingga Pos P2U dan Ka. KPLP dapat mengakses aplikasi lewat peramban
    tanpa perlu konfigurasi jaringan, router, maupun kabel LAN.
#>

[CmdletBinding()]
param (
    [int]$Port = 0
)

$ErrorActionPreference = "Stop"
$root = Resolve-Path (Join-Path $PSScriptRoot "..\..\")

Write-Host ""
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "            SIPANDA - PELUNCUR CLOUDFLARE TUNNEL (LINK ONLINE)                 " -ForegroundColor Cyan
Write-Host "          Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                   " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Tentukan Port Target (Prioritas: parameter, lalu port 8000, lalu port 80)
if ($Port -eq 0) {
    $conn8000 = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
    $conn80 = Get-NetTCPConnection -LocalPort 80 -State Listen -ErrorAction SilentlyContinue

    if ($conn8000) {
        $Port = 8000
        Write-Host "[INFO] Terdeteksi Laravel Dev Server aktif di port 8000." -ForegroundColor Green
    } elseif ($conn80) {
        $Port = 80
        Write-Host "[INFO] Terdeteksi Web Server Produksi aktif di port 80." -ForegroundColor Green
    } else {
        $Port = 8000
        Write-Host "[PERINGATAN] Server web lokal belum terdeteksi aktif di port 8000 maupun 80." -ForegroundColor Yellow
        Write-Host "Pastikan 'mulai-dev.bat' sudah dijalankan di Komputer Pusat." -ForegroundColor Yellow
    }
}

# 2. Cari atau Unduh Biner cloudflared.exe
$cloudflaredCandidates = @(
    (Join-Path $root "deploy\windows\bin\cloudflared.exe"),
    (Join-Path $root "bin\cloudflared.exe"),
    (Get-Command "cloudflared.exe" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source)
)

$cloudflaredExe = $null
foreach ($cand in $cloudflaredCandidates) {
    if ($cand -and (Test-Path $cand)) {
        $cloudflaredExe = $cand
        break
    }
}

if (-not $cloudflaredExe) {
    $targetDir = Join-Path $root "deploy\windows\bin"
    if (-not (Test-Path $targetDir)) {
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
    }
    $cloudflaredExe = Join-Path $targetDir "cloudflared.exe"

    Write-Host "[INFO] Biner Cloudflare Tunnel belum tersedia di komputer." -ForegroundColor Cyan
    Write-Host "Mengunduh cloudflared.exe resmi dari Cloudflare (sekali saja)..." -ForegroundColor Cyan
    
    $downloadUrl = "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe"
    try {
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls13
        $wc = New-Object System.Net.WebClient
        $wc.DownloadFile($downloadUrl, $cloudflaredExe)
        Write-Host "[SUKSES] cloudflared.exe berhasil diunduh!" -ForegroundColor Green
    } catch {
        Write-Host "[GAGAL] Tidak dapat mengunduh cloudflared.exe: $($_.Exception.Message)" -ForegroundColor Red
        Write-Host "Periksa koneksi internet Komputer Pusat." -ForegroundColor Red
        exit 1
    }
}

Write-Host "[INFO] Menghubungkan ke jaringan Cloudflare Tunnel (Target: http://127.0.0.1:$Port)..." -ForegroundColor Cyan

# 3. Jalankan Process cloudflared dan Tangkap URL
$psi = New-Object System.Diagnostics.ProcessStartInfo
$psi.FileName = $cloudflaredExe
$psi.Arguments = "tunnel --url http://127.0.0.1:$Port"
$psi.RedirectStandardError = $true
$psi.RedirectStandardOutput = $true
$psi.UseShellExecute = $false
$psi.CreateNoWindow = $true

$proc = [System.Diagnostics.Process]::Start($psi)

$publicUrl = $null
$deadline = [DateTime]::Now.AddSeconds(25)

while ([DateTime]::Now -lt $deadline -and -not $publicUrl) {
    if ($proc.HasExited) {
        Write-Host "[GAGAL] Proses cloudflared berhenti mendadak (Exit code: $($proc.ExitCode))." -ForegroundColor Red
        break
    }

    $line = $proc.StandardError.ReadLine()
    if ($line) {
        if ($line -match '(https://[a-zA-Z0-9-]+\.trycloudflare\.com)') {
            $publicUrl = $matches[1]
            break
        }
    }
}

if (-not $publicUrl) {
    Write-Host "[GAGAL] Gagal mendapatkan alamat link dari Cloudflare dalam 25 detik." -ForegroundColor Red
    Write-Host "Pastikan koneksi internet aktif." -ForegroundColor Yellow
    if (-not $proc.HasExited) { $proc.Kill() }
    exit 1
}

$scanUrl = "$publicUrl/scan"
$desktopDir = [System.Environment]::GetFolderPath([System.Environment+SpecialFolder]::Desktop)
if (-not $desktopDir -or -not (Test-Path $desktopDir)) {
    $desktopDir = Join-Path $env:USERPROFILE "Desktop"
}
$linkFile = Join-Path $desktopDir "LINK-ONLINE-SIPANDA.txt"

# 4. Salin ke Clipboard & Buat Berkas di Desktop
try {
    Set-Clipboard -Value $publicUrl -ErrorAction SilentlyContinue
} catch {}

$fileContent = @"
===============================================================================
                     LINK AKSES ONLINE APLIKASI SIPANDA
             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
===============================================================================
Waktu Dibuat : $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
Status Link  : AKTIF (via Cloudflare Tunnel Resmi)

1. ALAMAT UNTUK KOMPUTER POS JAGA (P2U) - PEMINDAI BARCODE:
   $scanUrl
   * Buka link ini di Google Chrome PC Pos Jaga P2U.
   * Petugas P2U login dengan akun regu jaga, layar siap scan barcode.

2. ALAMAT UNTUK KOMPUTER KA. KPLP & ADMIN (DASHBOARD & VALIDASI):
   $publicUrl
   * Buka link ini di Google Chrome PC Ka. KPLP atau Admin.
   * Login sebagai Ka. KPLP (validator) untuk memantau grafik dan berita acara.

===============================================================================
CATATAN PENTING:
- Link di atas otomatis aktif selama jendela 'SIPANDA - Cloudflare Tunnel'
  di Komputer Pusat TETAP TERBUKA.
- Tidak perlu instal apapun di PC Pos Jaga maupun PC Ka. KPLP!
===============================================================================
"@

try {
    $fileContent | Out-File -FilePath $linkFile -Encoding UTF8 -Force
} catch {}

# 5. Tampilkan Banner Sukses yang Jelas & Ramah
Write-Host ""
Write-Host "================================================================================" -ForegroundColor Green
Write-Host "                    LINK ONLINE SIPANDA TELAH AKTIF!                           " -ForegroundColor Green
Write-Host "================================================================================" -ForegroundColor Green
Write-Host ""
Write-Host "  1. UNTUK KOMPUTER POS JAGA P2U (Layar Scan Barcode):" -ForegroundColor White
Write-Host "     $scanUrl" -ForegroundColor Cyan
Write-Host ""
Write-Host "  2. UNTUK KOMPUTER KA. KPLP & ADMIN (Validasi & Dashboard):" -ForegroundColor White
Write-Host "     $publicUrl" -ForegroundColor Cyan
Write-Host ""
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "  [v] Link telah OTOMATIS DISALIN ke Clipboard Anda (Bisa langsung Ctrl+V di WA)!" -ForegroundColor Green
Write-Host "  [v] Petunjuk juga tersimpan di Desktop: LINK-ONLINE-SIPANDA.txt" -ForegroundColor Green
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host ""
Write-Host "  PERINGATAN: JANGAN TUTUP jendela ini selama aplikasi sedang digunakan!" -ForegroundColor Yellow
Write-Host "  Tekan Ctrl+C untuk menghentikan link online." -ForegroundColor Gray
Write-Host ""

# 6. Stream log latar belakang agar proses tetap hidup
try {
    while (-not $proc.HasExited) {
        $line = $proc.StandardError.ReadLine()
        # Biarkan proses berjalan hening, hanya tampilkan jika ada error kritis
        if ($line -and $line -match 'ERR') {
            Write-Host $line -ForegroundColor Red
        }
        Start-Sleep -Milliseconds 100
    }
} finally {
    if (-not $proc.HasExited) {
        $proc.Kill()
    }
}
