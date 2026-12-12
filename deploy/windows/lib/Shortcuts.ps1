<#
.SYNOPSIS
    Manajemen Pembersihan Pintasan Desktop SIPANDA
    Lapas Kelas II Banjarmasin
.DESCRIPTION
    Membersihkan pintasan desktop lama agar Desktop pengguna tetap rapi;
    akses cepat dikelola melalui Start Menu Windows dan Panel Kontrol SIPANDA.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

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
        "$DesktopPath\Panel Kontrol SIPANDA.lnk",
        "$DesktopPath\Buka SIPANDA.url",
        "$DesktopPath\Layar Scan.url",
        "$DesktopPath\Perbaiki SIPANDA.lnk",
        "$DesktopPath\Pulihkan SIPANDA dari Cadangan.lnk",
        "$DesktopPath\Kirim Diagnosa.lnk",
        "$DesktopPath\Layanan WhatsApp SIPANDA.lnk",
        "$DesktopPath\Bagikan Link Online (Cloudflare Tunnel).lnk",
        "$DesktopPath\ALAMAT-SIPANDA.txt",
        "$DesktopPath\LINK-ONLINE-SIPANDA.txt",
        "$DesktopPath\Buka SPION.url",
        "$DesktopPath\Layar Scan P2U.url",
        "$DesktopPath\Perbaiki SPION.lnk",
        "$DesktopPath\ALAMAT-SPION.txt"
    )

    $publicDesktop = [System.Environment]::GetFolderPath('CommonDesktopDirectory')
    $targets = @()
    foreach ($sc in $shortcuts) { $targets += $sc }
    if ($publicDesktop -and ($publicDesktop -ne $DesktopPath)) {
        foreach ($sc in $shortcuts) {
            $leaf = Split-Path $sc -Leaf
            $targets += (Join-Path $publicDesktop $leaf)
        }
    }

    foreach ($sc in $targets) {
        if (Test-Path $sc) {
            Remove-Item -Path $sc -Force -ErrorAction SilentlyContinue
        }
    }

    Write-SipandaLog -Message "Pintasan desktop SIPANDA telah dibersihkan." -Level "SUCCESS"
}

