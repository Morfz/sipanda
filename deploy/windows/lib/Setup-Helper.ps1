<#
.SYNOPSIS
    Jembatan Pemasang Inno Setup ke Pustaka PowerShell
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Titik masuk (entry-point) yang dipanggil oleh berkas sipanda-setup.iss / spion-setup.iss
    untuk mengeksekusi logika instalasi, pembaruan, dan pencopotan tanpa duplikasi logika di Pascal Script.
#>

[CmdletBinding()]
param (
    [Parameter(Mandatory = $true)]
    [ValidateSet("PreInstall", "PostInstall", "Uninstall")]
    [string]$Action,

    [string]$AppDir = "C:\SIPANDA",
    [string]$DataDir = "C:\SIPANDA-Data",
    [int]$Port = 80,
    [string]$InstitutionName = "Lapas Kelas II Banjarmasin",
    [string]$PasswordFile = "",
    [int]$IsUpgrade = 0,
    [int]$KeepData = 1,
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"
$libDir = $PSScriptRoot

. "$libDir\Common.ps1"
. "$libDir\Lifecycle.ps1"

$logFile = if ($Action -eq "Uninstall" -and $KeepData -eq 0) {
    "$env:TEMP\sipanda-uninstall-bridge.log"
} else {
    "$DataDir\logs\installer-bridge.log"
}

function Stop-SipandaPanelProcesses {
    if ($DryRun) { return }
    try {
        Get-Process -Name "SIPANDA-Panel" -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
        $psProcs = Get-CimInstance Win32_Process -Filter "Name='powershell.exe' OR Name='pwsh.exe'" -ErrorAction SilentlyContinue
        foreach ($p in $psProcs) {
            if ($p.ProcessId -ne $PID -and $p.CommandLine -match 'panel-sipanda\.ps1') {
                Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue
            }
        }
    } catch { }
}

function Stop-AllSipandaRuntimeProcesses {
    if ($DryRun) { return }
    Stop-SipandaPanelProcesses
    try {
        Stop-Process -Name "httpd", "php", "cloudflared" -Force -ErrorAction SilentlyContinue
        $nodeProcs = Get-CimInstance Win32_Process -Filter "Name='node.exe'" -ErrorAction SilentlyContinue
        foreach ($np in $nodeProcs) {
            if ($np.CommandLine -match 'services[/\\]whatsapp') {
                Stop-Process -Id $np.ProcessId -Force -ErrorAction SilentlyContinue
            }
        }
    } catch { }
}

try {
    switch ($Action) {
        "PreInstall" {
            Write-SipandaLog -Message "Inno Setup: Memulai tahap PreInstall (IsUpgrade: $IsUpgrade)..." -Level "INFO" -LogFile $logFile
            Stop-AllSipandaRuntimeProcesses
            if ($IsUpgrade -eq 1) {
                # Hentikan layanan lama & buat cadangan pra-pembaruan
                Stop-ApacheService -ServiceName "SIPANDA-Web" -AppDir $AppDir -DryRun:$DryRun
                Stop-ApacheService -ServiceName "SPION-Web" -AppDir $AppDir -DryRun:$DryRun
                Invoke-PreUpgradeBackup -DataDir $DataDir | Out-Null
            }
        }

        "PostInstall" {
            Write-SipandaLog -Message "Inno Setup: Memulai tahap PostInstall..." -Level "INFO" -LogFile $logFile
            $upgradeSwitch = ($IsUpgrade -eq 1)

            Install-SipandaApp -AppDir $AppDir `
                              -DataDir $DataDir `
                              -Port $Port `
                              -InstitutionName $InstitutionName `
                              -PasswordFile $PasswordFile `
                              -IsUpgrade:$upgradeSwitch `
                              -DryRun:$DryRun `
                              -LogFile "$DataDir\logs\install.log"
        }

        "Uninstall" {
            Write-SipandaLog -Message "Inno Setup: Memulai tahap Uninstall (KeepData: $KeepData)..." -Level "INFO" -LogFile $logFile
            Stop-AllSipandaRuntimeProcesses
            $keepDataBool = ($KeepData -eq 1)
            $uninstallLog = if ($KeepData -eq 0) { "$env:TEMP\sipanda-hapus.log" } else { "$DataDir\logs\install.log" }

            Uninstall-SipandaApp -AppDir $AppDir `
                                -DataDir $DataDir `
                                -KeepData $keepDataBool `
                                -DryRun:$DryRun `
                                -LogFile $uninstallLog
        }
    }
    exit 0
} catch {
    Write-SipandaLog -Message "GALAT PADA SETUP-HELPER ($Action): $($_.Exception.Message)" -Level "ERROR" -LogFile $logFile
    Write-Error $_.Exception.Message
    exit 1
}
