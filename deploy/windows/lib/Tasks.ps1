<#
.SYNOPSIS
    Manajemen Tugas Terjadwal Windows Task Scheduler
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pembuatan dan penghapusan tugas terjadwal
    (SIPANDA-Scheduler per menit dan SIPANDA-Backup-Harian setiap pukul 02:00)
    menggunakan akun NT AUTHORITY\LocalService.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Install-ScheduledTasks {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [string]$PhpExe = "$AppDir\php\php.exe",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pembuatan tugas terjadwal SIPANDA-Scheduler dan SIPANDA-Backup-Harian." -Level "INFO"
        return
    }

    if (!(Test-Path $PhpExe)) {
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd) { $PhpExe = $phpCmd.Source }
        else { throw "PHP CLI tidak ditemukan di: $PhpExe" }
    }

    Write-SipandaLog -Message "Mendaftarkan tugas terjadwal ke Windows Task Scheduler (LocalService)..." -Level "INFO"

    # Hapus tugas lama jika ada (termasuk tugas SPION)
    & schtasks.exe /Delete /F /TN "SPION-Scheduler" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SPION-Backup-Harian" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SIPANDA-Scheduler" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SIPANDA-Backup-Harian" 2>&1 | Out-Null

    $artisan = "$AppDir\artisan"

    # 1. SIPANDA-Scheduler: setiap 1 menit
    $cmdScheduler = "`"$PhpExe`" `"$artisan`" schedule:run"
    & schtasks.exe /Create /F /TN "SIPANDA-Scheduler" /TR "$cmdScheduler" /SC MINUTE /MO 1 /RU "NT AUTHORITY\LocalService" | Out-Null

    # 2. SIPANDA-Backup-Harian: harian pukul 02:00
    $cmdBackup = "`"$PhpExe`" `"$artisan`" sipanda:backup"
    & schtasks.exe /Create /F /TN "SIPANDA-Backup-Harian" /TR "$cmdBackup" /SC DAILY /ST 02:00 /RU "NT AUTHORITY\LocalService" | Out-Null

    Write-SipandaLog -Message "Tugas terjadwal SIPANDA-Scheduler (1 mnt) dan SIPANDA-Backup-Harian (02:00) berhasil didaftarkan." -Level "SUCCESS"
}

function Uninstall-ScheduledTasks {
    [CmdletBinding()]
    param ([switch]$DryRun)

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi penghapusan tugas terjadwal." -Level "INFO"
        return
    }

    Write-SipandaLog -Message "Menghapus tugas terjadwal SIPANDA dan SPION..." -Level "INFO"
    & schtasks.exe /Delete /F /TN "SIPANDA-Scheduler" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SIPANDA-Backup-Harian" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SPION-Scheduler" 2>&1 | Out-Null
    & schtasks.exe /Delete /F /TN "SPION-Backup-Harian" 2>&1 | Out-Null
    Write-SipandaLog -Message "Seluruh tugas terjadwal SIPANDA berhasil dicopot." -Level "SUCCESS"
}

