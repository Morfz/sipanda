<#
.SYNOPSIS
    SIPANDA - Peluncur Cloudflare Tunnel (Bagikan Link Online)
    Lapas Kelas II Banjarmasin
.DESCRIPTION
    Menghubungkan aplikasi lokal SIPANDA ke jaringan Cloudflare Tunnel
    sehingga Pos P2U dan Kasubsi Keamanan dapat mengakses aplikasi lewat peramban
    tanpa perlu konfigurasi jaringan, router, maupun kabel LAN.
#>

[CmdletBinding()]
param (
    [int]$Port = 0
)

$ErrorActionPreference = "Stop"
if (Test-Path (Join-Path $PSScriptRoot "..\..\artisan")) {
    $root = (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
} elseif (Test-Path (Join-Path $PSScriptRoot "..\..\..\artisan")) {
    $root = (Resolve-Path (Join-Path $PSScriptRoot "..\..\..")).Path
} else {
    $root = (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
}

Write-Host ""
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "            SIPANDA - PELUNCUR CLOUDFLARE TUNNEL (LINK ONLINE)                 " -ForegroundColor Cyan
Write-Host "                     Lapas Kelas II Banjarmasin                                  " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Tentukan Port Target (Prioritas: parameter -> port.txt -> port aktif 80/8080/8000)
$configuredPort = 0
$portTxtPath = Join-Path $root "port.txt"
if (Test-Path $portTxtPath) {
    $rawPort = (Get-Content $portTxtPath -Raw -ErrorAction SilentlyContinue).Trim()
    [void][int]::TryParse($rawPort, [ref]$configuredPort)
}

if ($Port -eq 0) {
    $candidates = @()
    foreach ($p in @($configuredPort, 80, 8080, 8000)) {
        if ($p -gt 0 -and ($candidates -notcontains $p)) {
            $candidates += $p
        }
    }

    $listeningPort = 0
    foreach ($candPort in $candidates) {
        $conn = Get-NetTCPConnection -LocalPort $candPort -State Listen -ErrorAction SilentlyContinue
        if ($conn) {
            $listeningPort = $candPort
            break
        }
    }

    if ($listeningPort -gt 0) {
        $Port = $listeningPort
        Write-Host "[INFO] Terdeteksi Web Server SIPANDA aktif di port $Port." -ForegroundColor Green
    } else {
        $Port = if ($configuredPort -gt 0) { $configuredPort } else { 8000 }
        Write-Host "[PERINGATAN] Server web lokal belum terdeteksi aktif di port $Port." -ForegroundColor Yellow
        Write-Host "Pastikan layanan SIPANDA-Web atau 'mulai-dev.bat' sudah berjalan di Komputer Pusat." -ForegroundColor Yellow
    }
}

# 2. Cari atau Unduh Biner cloudflared.exe (cek DataDir milik Panel Kontrol lebih dulu)
$dataDir = "C:\SIPANDA-Data"
$dataDirTxt = Join-Path $root "datadir.txt"
if (Test-Path $dataDirTxt) {
    $customDataDir = (Get-Content $dataDirTxt -Raw -ErrorAction SilentlyContinue).Trim()
    if ($customDataDir) {
        $dataDir = $customDataDir
    }
}

$cloudflaredCandidates = @(
    (Join-Path $dataDir "bin\cloudflared.exe"),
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
    $targetDir = if (Test-Path $dataDir) { Join-Path $dataDir "bin" } else { Join-Path $root "deploy\windows\bin" }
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
$psi.RedirectStandardOutput = $false
$psi.UseShellExecute = $false
$psi.CreateNoWindow = $true

$proc = [System.Diagnostics.Process]::Start($psi)

$publicUrl = $null
$deadline = [DateTime]::Now.AddSeconds(25)
$readTask = $proc.StandardError.ReadLineAsync()

while ([DateTime]::Now -lt $deadline -and -not $publicUrl) {
    if ($proc.HasExited) {
        Write-Host "[GAGAL] Proses cloudflared berhenti mendadak (Exit code: $($proc.ExitCode))." -ForegroundColor Red
        break
    }

    if ($readTask.Wait(500)) {
        $line = $readTask.Result
        if ($null -ne $line) {
            if ($line -match '(https://[a-zA-Z0-9-]+\.trycloudflare\.com)') {
                $publicUrl = $matches[1]
                break
            }
            $readTask = $proc.StandardError.ReadLineAsync()
        } else {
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

# 4. Salin ke Clipboard & Simpan Status Aplikasi
try {
    Set-Clipboard -Value $publicUrl -ErrorAction SilentlyContinue
} catch {}

# Simpan metadata tunnel ke storage/app/tunnel.json (UTF-8 tanpa BOM agar json_decode PHP valid)
$tunnelJsonPaths = @(
    (Join-Path $root "storage\app\tunnel.json"),
    (Join-Path $dataDir "storage\app\tunnel.json")
) | Select-Object -Unique
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)

$tunnelData = @{
    active = $true
    public_url = $publicUrl
    scan_url = $scanUrl
    qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=$([System.Uri]::EscapeDataString($publicUrl))"
    created_at = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
} | ConvertTo-Json

foreach ($tPath in $tunnelJsonPaths) {
    try {
        $tDir = Split-Path -Parent $tPath
        if (-not (Test-Path $tDir)) {
            New-Item -ItemType Directory -Path $tDir -Force | Out-Null
        }
        [System.IO.File]::WriteAllText($tPath, $tunnelData, $utf8NoBom)
    } catch {}
}

# 5. Tampilkan Banner Sukses & QR Code di Terminal
Write-Host ""
Write-Host "================================================================================" -ForegroundColor Green
Write-Host "                    LINK ONLINE SIPANDA TELAH AKTIF!                           " -ForegroundColor Green
Write-Host "================================================================================" -ForegroundColor Green
Write-Host ""
Write-Host "  1. UNTUK KOMPUTER POS JAGA P2U (Layar Scan Barcode):" -ForegroundColor White
Write-Host "     $scanUrl" -ForegroundColor Cyan
Write-Host ""
Write-Host "  2. UNTUK KOMPUTER KASUBSI KEAMANAN & ADMIN (Validasi & Dashboard):" -ForegroundColor White
Write-Host "     $publicUrl" -ForegroundColor Cyan
Write-Host ""

# Tampilkan QR Code ASCII di terminal jika Node.js dan qrcode-terminal tersedia
$qrModule = Join-Path $root "services\whatsapp\node_modules\qrcode-terminal"
$nodePortable = Join-Path $root "services\whatsapp\bin\node.exe"
$nodeBin = if (Test-Path $nodePortable) { $nodePortable } else { (Get-Command "node" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source) }
if ((Test-Path $qrModule) -and $nodeBin) {
    Write-Host "  📱 PINDAI QR CODE INI MENGGUNAKAN KAMERA HP / TABLET:" -ForegroundColor Yellow
    Write-Host ""
    try {
        $qrModuleJs = $qrModule.Replace('\', '/')
        & $nodeBin -e "require('$qrModuleJs').generate('$publicUrl', {small: true})"
    } catch {}
    Write-Host ""
}

Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "  [v] Link telah OTOMATIS DISALIN ke Clipboard (Bisa langsung Ctrl+V di WA)!" -ForegroundColor Green
Write-Host "--------------------------------------------------------------------------------" -ForegroundColor DarkGray

# 6. Opsi Pengiriman Tautan & QR Code ke WhatsApp
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=$([System.Uri]::EscapeDataString($publicUrl))"
$waMessage = "🌐 *LINK AKSES ONLINE SIPANDA*`n🏛️ *Lapas Kelas II Banjarmasin*`n`nBerikut tautan resmi akses online SIPANDA (via Cloudflare Tunnel):`n`n📍 *Layar Scan Barcode Pos P2U:*`n$scanUrl`n`n📊 *Dashboard & Validasi Kasubsi Keamanan / Admin:*`n$publicUrl`n`n📱 *QR Code Akses Cepat:*`n$qrImageUrl`n`n🕒 Diterbitkan: $(Get-Date -Format 'dd/MM/yyyy HH:mm:ss') WITA`n_Jaga kerahasiaan tautan ini hanya untuk petugas kedinasan._"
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
    $targetInput = Read-Host "  Masukkan nomor WA / ID Grup tujuan [contoh: 628123456789]"

    if ([string]::IsNullOrWhiteSpace($targetInput)) {
        Write-Host "  [INFO] Nomor tujuan kosong. Membuka WhatsApp Web di browser..." -ForegroundColor Cyan
        Start-Process $waWebShareUrl
    } else {
        # Baca WA_API_KEY dari services\whatsapp\.env bila ada
        $waHeaders = @{}
        $waEnvPath = Join-Path $root "services\whatsapp\.env"
        if (Test-Path $waEnvPath) {
            foreach ($envLine in (Get-Content $waEnvPath -ErrorAction SilentlyContinue)) {
                if ($envLine -match '^\s*WA_API_KEY\s*=\s*(.+?)\s*$') {
                    $parsedKey = $matches[1].Trim('"', "'")
                    if ($parsedKey) { $waHeaders['x-api-key'] = $parsedKey }
                    break
                }
            }
        }

        # Periksa status service WhatsApp
        $waServiceReady = $false
        try {
            $statusResp = Invoke-RestMethod -Uri "http://127.0.0.1:3721/status" -Method Get -Headers $waHeaders -TimeoutSec 3 -ErrorAction SilentlyContinue
            if ($statusResp -and $statusResp.status -eq 'connected') {
                $waServiceReady = $true
            }
        } catch {}

        if ($waServiceReady) {
            try {
                $jsonBody = @{
                    to      = $targetInput.Trim()
                    message = $waMessage
                } | ConvertTo-Json
                $jsonBytes = [System.Text.Encoding]::UTF8.GetBytes($jsonBody)
                $sendResp = Invoke-RestMethod -Uri "http://127.0.0.1:3721/send" -Method Post -Headers $waHeaders -Body $jsonBytes -ContentType "application/json; charset=utf-8" -TimeoutSec 10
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

# 7. Stream log latar belakang tanpa memblokir agar Ctrl+C tetap responsif
try {
    $bgTask = $proc.StandardError.ReadLineAsync()
    while (-not $proc.HasExited) {
        if ($bgTask.Wait(500)) {
            $line = $bgTask.Result
            if ($null -eq $line) { break }
            if ($line -match 'ERR') {
                Write-Host $line -ForegroundColor Red
            }
            $bgTask = $proc.StandardError.ReadLineAsync()
        }
    }
} finally {
    if (-not $proc.HasExited) {
        $proc.Kill()
    }
    # Hapus penanda aktif di storage/app/tunnel.json
    $inactiveData = @{
        active = $false
        closed_at = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
    } | ConvertTo-Json
    foreach ($tPath in $tunnelJsonPaths) {
        try {
            if (Test-Path $tPath) {
                [System.IO.File]::WriteAllText($tPath, $inactiveData, $utf8NoBom)
            }
        } catch {}
    }
}
