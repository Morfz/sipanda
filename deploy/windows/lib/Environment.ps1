<#
.SYNOPSIS
    Konfigurasi Lingkungan, Apache, PHP, dan Hak Akses Berkas
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyiapkan berkas .env produksi, httpd.conf Apache 2.4, php.ini,
    menyimpan metadata port & data dir, serta menegakkan Least Privilege (icacls).
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Configure-ApacheHttpd {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [Parameter(Mandatory = $true)]
        [string]$DataDir,
        [Parameter(Mandatory = $true)]
        [int]$Port,
        [string]$TemplateFile = "",
        [string]$TargetFile = "",
        [switch]$DryRun
    )

    if ([string]::IsNullOrEmpty($TemplateFile)) {
        $candidates = @(
            "$AppDir\apache\conf\httpd.conf.template",
            "$AppDir\deploy\windows\conf\httpd.conf.template",
            "$PSScriptRoot\..\conf\httpd.conf.template",
            "$PSScriptRoot\conf\httpd.conf.template"
        )
        foreach ($c in $candidates) {
            if (Test-Path $c) {
                $TemplateFile = $c
                break
            }
        }
    }

    if ([string]::IsNullOrEmpty($TargetFile)) {
        $TargetFile = "$AppDir\apache\conf\httpd.conf"
    }

    if ([string]::IsNullOrEmpty($TemplateFile) -or !(Test-Path $TemplateFile)) {
        if ($DryRun) {
            Write-SipandaLog -Message "Template Apache httpd.conf tidak ditemukan pada mode simulasi. Melewati pembuatan berkas httpd.conf." -Level "WARN"
            return
        }
        throw "Berkas template Apache httpd.conf tidak ditemukan."
    }

    $content = Get-Content -Path $TemplateFile -Raw -Encoding UTF8
    $content = $content.Replace('@@SRVROOT@@', (Format-ToForwardSlash "$AppDir\apache"))
    $content = $content.Replace('@@APP_DIR@@', (Format-ToForwardSlash $AppDir))
    $content = $content.Replace('@@PHP_DIR@@', (Format-ToForwardSlash "$AppDir\php"))
    $content = $content.Replace('@@DATA_DIR@@', (Format-ToForwardSlash $DataDir))
    $content = $content.Replace('@@PORT@@', $Port.ToString())

    $targetDir = Split-Path -Parent $TargetFile
    if (!(Test-Path $targetDir)) {
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
    }

    $targetDir = Split-Path -Parent $TargetFile
    if (!(Test-Path $targetDir)) {
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
    }

    [System.IO.File]::WriteAllText($TargetFile, $content, [System.Text.Encoding]::UTF8)
    Write-SipandaLog -Message "Konfigurasi Apache httpd.conf berhasil ditulis ke: $TargetFile (Port: $Port)" -Level "SUCCESS"
}

function Configure-PhpIni {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [Parameter(Mandatory = $true)]
        [string]$DataDir,
        [string]$TemplateFile = "",
        [string]$TargetFile = "",
        [switch]$DryRun
    )

    if ([string]::IsNullOrEmpty($TemplateFile)) {
        $candidates = @(
            "$AppDir\deploy\windows\conf\php.ini-production",
            "$PSScriptRoot\..\conf\php.ini-production",
            "$PSScriptRoot\conf\php.ini-production",
            "$AppDir\php\php.ini"
        )
        foreach ($c in $candidates) {
            if (Test-Path $c) {
                $TemplateFile = $c
                break
            }
        }
    }

    if ([string]::IsNullOrEmpty($TargetFile)) {
        $TargetFile = "$AppDir\php\php.ini"
    }

    if ([string]::IsNullOrEmpty($TemplateFile) -or !(Test-Path $TemplateFile)) {
        Write-SipandaLog -Message "Berkas template php.ini tidak ditemukan. Melewati konfigurasi php.ini." -Level "WARN"
        return
    }

    $phpDirSlash = Format-ToForwardSlash "$AppDir\php"
    $content = Get-Content -Path $TemplateFile -Raw -Encoding UTF8
    $content = $content.Replace('@@DATA_DIR@@', (Format-ToForwardSlash $DataDir))
    $content = $content.Replace('@@PHP_DIR@@', $phpDirSlash)
    $content = $content.Replace('@@APP_DIR@@', (Format-ToForwardSlash $AppDir))
    if ($content -match 'extension_dir\s*=\s*"ext"') {
        $content = $content -replace 'extension_dir\s*=\s*"ext"', "extension_dir = `"$phpDirSlash/ext`""
    }

    $targetDir = Split-Path -Parent $TargetFile
    if (!(Test-Path $targetDir)) {
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
    }

    [System.IO.File]::WriteAllText($TargetFile, $content, [System.Text.Encoding]::UTF8)
    Write-SipandaLog -Message "Konfigurasi php.ini berhasil diperbarui dengan DATA_DIR: $DataDir (ext: $phpDirSlash/ext)" -Level "SUCCESS"
}

function Set-EnvKey {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$EnvFile,
        [Parameter(Mandatory = $true)]
        [string]$Key,
        [Parameter(Mandatory = $true)]
        [string]$Value
    )

    if (!(Test-Path $EnvFile)) {
        New-Item -ItemType File -Path $EnvFile -Force | Out-Null
    }

    $lines = @(Get-Content -Path $EnvFile -Encoding UTF8 -ErrorAction SilentlyContinue)
    $found = $false
    $prefix = "$Key="
    $commentPrefix = "# $Key="

    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i].StartsWith($prefix) -or $lines[$i].StartsWith($commentPrefix)) {
            $lines[$i] = "$Key=$Value"
            $found = $true
            break
        }
    }

    if (-not $found) {
        $lines += "$Key=$Value"
    }

    [System.IO.File]::WriteAllLines($EnvFile, $lines, [System.Text.Encoding]::UTF8)
}

function Configure-LaravelEnv {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [Parameter(Mandatory = $true)]
        [string]$DataDir,
        [int]$Port = 80,
        [string]$InstitutionName = "Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin"
    )

    $envFile = "$AppDir\.env"
    $envExample = "$AppDir\.env.example"

    if (!(Test-Path $envFile) -and (Test-Path $envExample)) {
        Copy-Item -Path $envExample -Destination $envFile -Force
    }

    $dbFile = "$DataDir\database\database.sqlite"
    $appUrl = Get-AppUrl -Port $Port

    Set-EnvKey -EnvFile $envFile -Key "APP_NAME" -Value "SIPANDA"
    Set-EnvKey -EnvFile $envFile -Key "APP_ENV" -Value "production"
    Set-EnvKey -EnvFile $envFile -Key "APP_DEBUG" -Value "false"
    Set-EnvKey -EnvFile $envFile -Key "APP_URL" -Value $appUrl
    Set-EnvKey -EnvFile $envFile -Key "DB_CONNECTION" -Value "sqlite"
    Set-EnvKey -EnvFile $envFile -Key "DB_DATABASE" -Value (Format-ToForwardSlash $dbFile)
    Set-EnvKey -EnvFile $envFile -Key "SIPANDA_INSTITUTION_NAME" -Value "`"$InstitutionName`""
    Set-EnvKey -EnvFile $envFile -Key "SPION_INSTITUTION_NAME" -Value "`"$InstitutionName`""

    Write-SipandaLog -Message "Konfigurasi .env produksi berhasil diterapkan: $envFile" -Level "SUCCESS"
}

function Set-SecurityAcls {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [Parameter(Mandatory = $true)]
        [string]$DataDir,
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Melewati penegakan icacls untuk AppDir dan DataDir." -Level "INFO"
        return
    }

    Write-SipandaLog -Message "Menegakkan Hak Akses Minimum (Least Privilege) via icacls..." -Level "INFO"

    try {
        # Folder Aplikasi: Read & Execute untuk NT AUTHORITY\LocalService
        & icacls.exe "$AppDir" /grant "NT AUTHORITY\LocalService:(OI)(CI)RX" /T /Q | Out-Null

        # Folder Data: Modify untuk NT AUTHORITY\LocalService, Full Control untuk Administrators & SYSTEM
        & icacls.exe "$DataDir" /grant "NT AUTHORITY\LocalService:(OI)(CI)M" /T /Q | Out-Null
        & icacls.exe "$DataDir" /grant "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" /T /Q | Out-Null

        Write-SipandaLog -Message "Izin akses berkas aman (LocalService RX pada App, M pada Data) berhasil ditegakkan." -Level "SUCCESS"
    } catch {
        Write-SipandaLog -Message "Penegakan icacls selesai dengan catatan: $($_.Exception.Message)" -Level "INFO"
    }
}

function Save-InstallMetadata {
    param (
        [string]$AppDir,
        [string]$DataDir,
        [int]$Port
    )

    [System.IO.File]::WriteAllText("$AppDir\port.txt", $Port.ToString(), [System.Text.Encoding]::UTF8)
    [System.IO.File]::WriteAllText("$AppDir\datadir.txt", $DataDir, [System.Text.Encoding]::UTF8)
    Write-SipandaLog -Message "Metadata instalasi tersimpan: port.txt ($Port), datadir.txt ($DataDir)" -Level "INFO"
}

