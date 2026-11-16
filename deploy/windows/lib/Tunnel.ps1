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

# 4. Salin ke Clipboard & Buat Berkas di Desktop serta Status Aplikasi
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

3. QR CODE AKSES CEPAT (SMARTPHONE):
   https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=$([System.Uri]::EscapeDataString($publicUrl))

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

# Simpan metadata tunnel ke storage/app/tunnel.json agar terbaca oleh antarmuka SIPANDA
$storageAppDir = Join-Path $root "storage\app"
$tunnelJsonPath = Join-Path $storageAppDir "tunnel.json"
try {
    if (-not (Test-Path $storageAppDir)) {
        New-Item -ItemType Directory -Path $storageAppDir -Force | Out-Null
    }
    $tunnelData = @{
        active = $true
        public_url = $publicUrl
        scan_url = $scanUrl
        qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=$([System.Uri]::EscapeDataString($publicUrl))"
        created_at = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
    } | ConvertTo-Json
    $tunnelData | Out-File -FilePath $tunnelJsonPath -Encoding UTF8 -Force
} catch {}

# 5. Tampilkan Banner Sukses & QR Code di Terminal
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

# Tampilkan QR Code ASCII di terminal jika Node.js dan qrcode-terminal tersedia
$qrModule = Join-Path $root "services\whatsapp\node_modules\qrcode-terminal"
if (Test-Path $qrModule) {
    Write-Host "  📱 PINDAI QR CODE INI MENGGUNAKAN KAMERA HP / TABLET:" -ForegroundColor Yellow
    Write-Host ""
    try {
        & node -e "require('./services/whatsapp/node_modules/qrcode-terminal').generate('$publicUrl', {small: true})"
    } catch {}
    Write-Host ""
}

Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "  [v] Link telah OTOMATIS DISALIN ke Clipboard (Bisa langsung Ctrl+V di WA)!" -ForegroundColor Green
Write-Host "  [v] Petunjuk juga tersimpan di Desktop: LINK-ONLINE-SIPANDA.txt" -ForegroundColor Green
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray

# 6. Opsi Pengiriman Tautan & QR Code ke WhatsApp
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=$([System.Uri]::EscapeDataString($publicUrl))"
$waMessage = "🌐 *LINK AKSES ONLINE SIPANDA*`n🏛️ *Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin*`n`nBerikut tautan resmi akses online SIPANDA (via Cloudflare Tunnel):`n`n📍 *Layar Scan Barcode Pos P2U:*`n$scanUrl`n`n📊 *Dashboard & Validasi Ka. KPLP / Admin:*`n$publicUrl`n`n📱 *QR Code Akses Cepat:*`n$qrImageUrl`n`n🕒 Diterbitkan: $(Get-Date -Format 'dd/MM/yyyy HH:mm:ss') WITA`n_Jaga kerahasiaan tautan ini hanya untuk petugas kedinasan._"
$encodedWa = [System.Uri]::EscapeDataString($waMessage)
$waWebShareUrl = "https://api.whatsapp.com/send?text=$encodedWa"

Write-Host ""
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "           PILIHAN PENGIRIMAN TAUTAN & QR CODE KE WHATSAPP                     " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "  [1] Kirim otomatis via WhatsApp Gateway Baileys (Port 3721)" -ForegroundColor White
Write-Host "  [2] Buka tautan WhatsApp Web di Browser untuk kirim 1-klik ke Kontak/Grup" -ForegroundColor White
Write-Host "  [Enter / 3] Lewati (Tautan tetap aktif di latar belakang)" -ForegroundColor Gray
Write-Host ""

$waChoice = Read-Host "  Pilih tindakan [1/2/3, default: 3]"

if ($waChoice -eq "1") {
    $targetInput = Read-Host "  Masukkan nomor WA / ID Grup tujuan [contoh: 628123456789 atau kosongkan untuk grup bawaan]"
    
    # Periksa status service WhatsApp
    $waServiceReady = $false
    try {
        $statusResp = Invoke-RestMethod -Uri "http://127.0.0.1:3721/status" -Method Get -TimeoutSec 3 -ErrorAction SilentlyContinue
        if ($statusResp -and $statusResp.status -eq 'connected') {
            $waServiceReady = $true
        }
    } catch {}

    if ($waServiceReady) {
        try {
            $bodyObj = @{
                message = $waMessage
            }
            if ($targetInput -and $targetInput.Trim() -ne "") {
                $bodyObj.to = $targetInput.Trim()
            }
            $jsonBody = $bodyObj | ConvertTo-Json
            $sendResp = Invoke-RestMethod -Uri "http://127.0.0.1:3721/send" -Method Post -Body $jsonBody -ContentType "application/json" -TimeoutSec 10
            if ($sendResp -and $sendResp.success) {
                Write-Host "  [SUKSES] Tautan online & QR Code berhasil dikirim ke WhatsApp!" -ForegroundColor Green
            } else {
                $errMsg = if ($sendResp.error) { $sendResp.error } else { "Gagal mengirim" }
                Write-Host "  [PERINGATAN] Gagal kirim ke WhatsApp: $errMsg" -ForegroundColor Yellow
                Write-Host "  Membuka opsi WhatsApp Web..." -ForegroundColor Cyan
                Start-Process $waWebShareUrl
            }
        } catch {
            Write-Host "  [PERINGATAN] Terjadi kesalahan saat memanggil service WhatsApp: $($_.Exception.Message)" -ForegroundColor Yellow
            Start-Process $waWebShareUrl
        }
    } else {
        Write-Host "  [INFO] Service WhatsApp (port 3721) belum terhubung atau QR belum di-scan." -ForegroundColor Yellow
        Write-Host "  Membuka WhatsApp Web di browser untuk berbagi 1-klik..." -ForegroundColor Cyan
        Start-Process $waWebShareUrl
    }
} elseif ($waChoice -eq "2") {
    Write-Host "  Membuka WhatsApp Web di browser..." -ForegroundColor Green
    Start-Process $waWebShareUrl
} else {
    Write-Host "  [INFO] Pengiriman dilewati. Tautan online tetap berjalan normal." -ForegroundColor Gray
}

Write-Host ""
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "  PERINGATAN: JANGAN TUTUP jendela ini selama aplikasi sedang digunakan!" -ForegroundColor Yellow
Write-Host "  Tekan Ctrl+C untuk menghentikan link online." -ForegroundColor Gray
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host ""

# 7. Stream log latar belakang agar proses tetap hidup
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
    # Hapus penanda aktif di storage/app/tunnel.json
    try {
        if (Test-Path $tunnelJsonPath) {
            $inactiveData = @{
                active = $false
                closed_at = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
            } | ConvertTo-Json
            $inactiveData | Out-File -FilePath $tunnelJsonPath -Encoding UTF8 -Force
        }
    } catch {}
}
