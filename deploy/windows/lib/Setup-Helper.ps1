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
    [string]$InstitutionName = "Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin",
    [string]$PasswordFile = "",
    [int]$IsUpgrade = 0,
    [int]$KeepData = 1,
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"
$libDir = $PSScriptRoot

. "$libDir\Common.ps1"
. "$libDir\Lifecycle.ps1"

$logFile = "$DataDir\logs\installer-bridge.log"

try {
    switch ($Action) {
        "PreInstall" {
            Write-SipandaLog -Message "Inno Setup: Memulai tahap PreInstall (IsUpgrade: $IsUpgrade)..." -Level "INFO" -LogFile $logFile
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
            $keepDataBool = ($KeepData -eq 1)

            Uninstall-SipandaApp -AppDir $AppDir `
                                -DataDir $DataDir `
                                -KeepData $keepDataBool `
                                -DryRun:$DryRun `
                                -LogFile "$DataDir\logs\install.log"
        }
    }
    exit 0
} catch {
    Write-SipandaLog -Message "GALAT PADA SETUP-HELPER ($Action): $($_.Exception.Message)" -Level "ERROR" -LogFile $logFile
    Write-Error $_.Exception.Message
    exit 1
}
