<#
.SYNOPSIS
    Manajemen Aturan Windows Defender Firewall
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pembukaan dan penghapusan port HTTP masuk (Inbound)
    pada Windows Firewall untuk profil Private dan Domain LAN Lapas.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Add-FirewallRule {
    [CmdletBinding()]
    param (
        [int]$Port = 80,
        [string]$RuleName = "SIPANDA Web Service (Port $Port)",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pembukaan port $Port pada Windows Firewall." -Level "INFO"
        return
    }

    Write-SipandaLog -Message "Mengonfigurasi Windows Firewall untuk port $Port (TCP)..." -Level "INFO"

    # Hapus aturan lama jika ada
    cmd.exe /c "netsh.exe advfirewall firewall delete rule name=`"$RuleName`" >nul 2>&1"
    cmd.exe /c "netsh.exe advfirewall firewall delete rule name=`"SPION Web Service (Port $Port)`" >nul 2>&1"

    # Tambahkan aturan inbound baru
    cmd.exe /c "netsh.exe advfirewall firewall add rule name=`"$RuleName`" dir=in action=allow protocol=TCP localport=$Port profile=private,domain >nul 2>&1"

    Write-SipandaLog -Message "Aturan Windows Firewall '$RuleName' berhasil diaktifkan." -Level "SUCCESS"
}

function Remove-FirewallRule {
    [CmdletBinding()]
    param (
        [int]$Port = 80,
        [string]$RuleName = "SIPANDA Web Service (Port $Port)",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi penghapusan aturan firewall port $Port." -Level "INFO"
        return
    }

    Write-SipandaLog -Message "Menghapus aturan Windows Firewall..." -Level "INFO"
    cmd.exe /c "netsh.exe advfirewall firewall delete rule name=`"$RuleName`" >nul 2>&1"
    cmd.exe /c "netsh.exe advfirewall firewall delete rule name=`"SPION Web Service (Port $Port)`" >nul 2>&1"
    Write-SipandaLog -Message "Aturan firewall berhasil dibersihkan." -Level "SUCCESS"
}

