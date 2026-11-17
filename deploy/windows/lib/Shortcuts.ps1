<#
.SYNOPSIS
    Manajemen Pintasan Desktop dan Berkas Informasi Alamat
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pembuatan berkas panduan alamat ALAMAT-SIPANDA.txt,
    pintasan peramban web (Buka SIPANDA, Layar Scan), serta pintasan utilitas pemeliharaan.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"
. "$libDir\Prerequisites.ps1"

function Create-AlamatInfoFile {
    [CmdletBinding()]
    param (
        [string]$DesktopPath = [System.Environment]::GetFolderPath('Desktop'),
        [int]$Port = 80,
        [string]$LanIP = (Get-LanIpAddress),
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pembuatan berkas ALAMAT-SIPANDA.txt." -Level "INFO"
        return
    }

    $urlLocal = Get-AppUrl -Port $Port
    $urlPublic = if ($Port -eq 80) { "http://$LanIP" } else { "http://$LanIP`:$Port" }

    $infoFile = "$DesktopPath\ALAMAT-SIPANDA.txt"
    $dateStr = Get-Date -Format "yyyy-MM-dd HH:mm:ss"

    $infoContent = @"
===============================================================================
                ALAMAT AKSES APLIKASI SIPANDA (LAN POS JAGA)                   
              Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin               
===============================================================================

Alamat untuk PC ini (Server)   : $urlLocal
Alamat untuk PC Pos Jaga (P2U) : $urlPublic
Alamat Layar Scan Langsung     : $urlPublic/scan

Kredensial Super Admin Awal:
- Username / Email : admin / admin@sipanda.local
- Password         : (Sesuai kata sandi yang ditentukan saat instalasi)

CARA MENGAKSES DARI PC POS JAGA / KLIEN LAIN:
1. Pastikan PC Pos Jaga dan PC Server terhubung ke kabel LAN / switch yang sama.
2. Buka peramban Google Chrome atau Microsoft Edge di PC Pos Jaga.
3. Ketikkan alamat di atas: $urlPublic
4. Buat bookmark di browser untuk memudahkan petugas jaga P2U.

===============================================================================
Waktu Pemasangan : $dateStr
"@

    [System.IO.File]::WriteAllText($infoFile, $infoContent, [System.Text.Encoding]::UTF8)
    Write-SipandaLog -Message "Berkas informasi alamat dibuat di: $infoFile" -Level "SUCCESS"
}

function Create-SipandaShortcuts {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [int]$Port = 80,
        [string]$DesktopPath = [System.Environment]::GetFolderPath('Desktop'),
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pembuatan pintasan desktop." -Level "INFO"
        return
    }

    $wsh = New-Object -ComObject WScript.Shell
    $urlLocal = Get-AppUrl -Port $Port
    $icoPath = "$AppDir\public\favicon.ico"

    # 1. Buka SIPANDA
    $scMain = $wsh.CreateShortcut("$DesktopPath\Buka SIPANDA.url")
    $scMain.TargetPath = $urlLocal
    $scMain.Save()

    # 2. Layar Scan
    $scScan = $wsh.CreateShortcut("$DesktopPath\Layar Scan.url")
    $scScan.TargetPath = "$urlLocal/scan"
    $scScan.Save()

    # 3. Pintasan Utilitas
    $toolsDir = if (Test-Path "$AppDir\tools") { "$AppDir\tools" } else { $AppDir }

    if (Test-Path "$toolsDir\perbaiki-sipanda.bat") {
        $scFix = $wsh.CreateShortcut("$DesktopPath\Perbaiki SIPANDA.lnk")
        $scFix.TargetPath = "$toolsDir\perbaiki-sipanda.bat"
        $scFix.WorkingDirectory = $toolsDir
        $scFix.Save()
    }

    if (Test-Path "$toolsDir\pulihkan-backup.bat") {
        $scRestore = $wsh.CreateShortcut("$DesktopPath\Pulihkan SIPANDA dari Cadangan.lnk")
        $scRestore.TargetPath = "$toolsDir\pulihkan-backup.bat"
        $scRestore.WorkingDirectory = $toolsDir
        $scRestore.Save()
    }

    if (Test-Path "$toolsDir\kirim-diagnosa.bat") {
        $scDiag = $wsh.CreateShortcut("$DesktopPath\Kirim Diagnosa.lnk")
        $scDiag.TargetPath = "$toolsDir\kirim-diagnosa.bat"
        $scDiag.WorkingDirectory = $toolsDir
        $scDiag.Save()
    }

    # 4. Pintasan Layanan Notifikasi WhatsApp
    $waBat = "$AppDir\services\whatsapp\start-wa.bat"
    if (Test-Path $waBat) {
        $scWa = $wsh.CreateShortcut("$DesktopPath\Layanan WhatsApp SIPANDA.lnk")
        $scWa.TargetPath = $waBat
        $scWa.WorkingDirectory = "$AppDir\services\whatsapp"
        $scWa.Save()
    }

    # 5. Pintasan Bagikan Link Online (Cloudflare Tunnel)
    $tunnelBat = "$AppDir\bagikan-link.bat"
    if (Test-Path $tunnelBat) {
        $scTunnel = $wsh.CreateShortcut("$DesktopPath\Bagikan Link Online (Cloudflare Tunnel).lnk")
        $scTunnel.TargetPath = $tunnelBat
        $scTunnel.WorkingDirectory = $AppDir
        $scTunnel.Save()
    }

    # Buka blokir seluruh pintasan desktop yang baru dibuat agar tidak dicekal Smart App Control
    Get-ChildItem -Path $DesktopPath -Filter "*SIPANDA*" -ErrorAction SilentlyContinue | Unblock-File -ErrorAction SilentlyContinue

    Write-SipandaLog -Message "Seluruh pintasan desktop SIPANDA berhasil disiapkan." -Level "SUCCESS"
}

function Remove-SipandaShortcuts {
    [CmdletBinding()]
    param (
        [string]$DesktopPath = [System.Environment]::GetFolderPath('Desktop'),
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pembersihan pintasan desktop." -Level "INFO"
        return
    }

    $shortcuts = @(
        "$DesktopPath\Buka SIPANDA.url",
        "$DesktopPath\Layar Scan.url",
        "$DesktopPath\Perbaiki SIPANDA.lnk",
        "$DesktopPath\Pulihkan SIPANDA dari Cadangan.lnk",
        "$DesktopPath\Kirim Diagnosa.lnk",
        "$DesktopPath\Layanan WhatsApp SIPANDA.lnk",
        "$DesktopPath\Bagikan Link Online (Cloudflare Tunnel).lnk",
        "$DesktopPath\ALAMAT-SIPANDA.txt",
        "$DesktopPath\Buka SPION.url",
        "$DesktopPath\Layar Scan P2U.url",
        "$DesktopPath\Perbaiki SPION.lnk",
        "$DesktopPath\ALAMAT-SPION.txt"
    )

    foreach ($sc in $shortcuts) {
        if (Test-Path $sc) {
            Remove-Item -Path $sc -Force -ErrorAction SilentlyContinue
        }
    }

    Write-SipandaLog -Message "Pintasan desktop SIPANDA telah dibersihkan." -Level "SUCCESS"
}

