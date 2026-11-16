<#
.SYNOPSIS
    Manajemen Layanan Windows Service (Apache SIPANDA-Web)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pasang, mulai, hentikan, dan hapus layanan Windows Service
    menggunakan akun berhak akses minimum (NT AUTHORITY\LocalService).
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Ensure-PhpBinaries {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir
    )

    $phpDestDir = "$AppDir\php"
    if (!(Test-Path "$phpDestDir\php.exe") -or !(Test-Path "$phpDestDir\php8ts.dll") -or !(Test-Path "$phpDestDir\php8apache2_4.dll")) {
        $phpSourceDir = $null
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd -and (Test-Path $phpCmd.Source)) {
            $phpSourceDir = Split-Path -Parent $phpCmd.Source
        }
        if (!$phpSourceDir -or !(Test-Path "$phpSourceDir\php.exe")) {
            $wingetDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"
            if (Test-Path "$wingetDir\php.exe") {
                $phpSourceDir = $wingetDir
            } elseif (Test-Path "C:\php\php.exe") {
                $phpSourceDir = "C:\php"
            } elseif (Test-Path "C:\SIPANDA\php\php.exe") {
                $phpSourceDir = "C:\SIPANDA\php"
            }
        }
        if ($phpSourceDir -and (Test-Path $phpSourceDir)) {
            Write-SipandaLog -Message "Menyiapkan biner runtime PHP dari $phpSourceDir..." -Level "INFO"
            if (!(Test-Path $phpDestDir)) { New-Item -ItemType Directory -Path $phpDestDir -Force | Out-Null }
            Copy-Item -Path "$phpSourceDir\*" -Destination $phpDestDir -Recurse -Force
        }
    }
}

function Ensure-ApacheBinaries {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir
    )

    $httpdExe = "$AppDir\apache\bin\httpd.exe"
    if (!(Test-Path $httpdExe)) {
        # Cek apakah arsip zip Apache tersedia di deploy\windows\vendor
        $zipCandidate = Get-ChildItem -Path "$AppDir\deploy\windows\vendor" -Filter "httpd-*.zip" -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($zipCandidate -and (Test-Path $zipCandidate.FullName)) {
            Write-SipandaLog -Message "Mengekstrak biner Apache dari $($zipCandidate.Name)..." -Level "INFO"
            $tempExtract = "$AppDir\apache_temp_extract"
            if (Test-Path $tempExtract) { Remove-Item -Path $tempExtract -Recurse -Force -ErrorAction SilentlyContinue }
            Expand-Archive -Path $zipCandidate.FullName -DestinationPath $tempExtract -Force
            if (Test-Path "$tempExtract\Apache24") {
                if (!(Test-Path "$AppDir\apache")) { New-Item -ItemType Directory -Path "$AppDir\apache" -Force | Out-Null }
                Copy-Item -Path "$tempExtract\Apache24\*" -Destination "$AppDir\apache" -Recurse -Force
            }
            Remove-Item -Path $tempExtract -Recurse -Force -ErrorAction SilentlyContinue
        }
    }
}

function Install-ApacheService {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [string]$ServiceName = "SIPANDA-Web",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pemasangan Windows Service $ServiceName (NT AUTHORITY\LocalService)." -Level "INFO"
        return
    }

    Ensure-PhpBinaries -AppDir $AppDir
    Ensure-ApacheBinaries -AppDir $AppDir

    # Salin dependensi runtime PHP ke apache\bin agar resolusi DLL Windows selalu berhasil
    $phpDepDlls = @("libsqlite3.dll", "libcrypto-3-x64.dll", "libssl-3-x64.dll", "libssh2.dll", "nghttp2.dll", "php8ts.dll")
    foreach ($dll in $phpDepDlls) {
        $srcDll = "$AppDir\php\$dll"
        if (Test-Path $srcDll) {
            Copy-Item -Path $srcDll -Destination "$AppDir\apache\bin" -Force -ErrorAction SilentlyContinue
        }
    }
    Get-ChildItem -Path "$AppDir\php\icu*.dll" -ErrorAction SilentlyContinue | ForEach-Object {
        Copy-Item -Path $_.FullName -Destination "$AppDir\apache\bin" -Force -ErrorAction SilentlyContinue
    }

    $httpdExe = "$AppDir\apache\bin\httpd.exe"
    if (!(Test-Path $httpdExe)) {
        throw "Biner Apache httpd.exe tidak ditemukan di: $httpdExe"
    }

    Write-SipandaLog -Message "Menyiapkan dan mendaftarkan Windows Service '$ServiceName'..." -Level "INFO"

    # Hentikan dan copot layanan lama jika ada (termasuk warisan SPION-Web)
    foreach ($svcName in @($ServiceName, "SPION-Web")) {
        Stop-ApacheService -ServiceName $svcName -AppDir $AppDir
        $svc = Get-Service -Name $svcName -ErrorAction SilentlyContinue
        if ($svc) {
            Write-SipandaLog -Message "Mencopot layanan Apache lama '$svcName'..." -Level "INFO"
            cmd.exe /c "`"$httpdExe`" -k uninstall -n $svcName >nul 2>&1"
            cmd.exe /c "sc.exe delete $svcName >nul 2>&1"
        }
    }

    # Pasang layanan baru via cmd.exe untuk mengisolasi penulisan banner STDERR Apache dari pipeline PowerShell
    Write-SipandaLog -Message "Memasang layanan Apache via httpd.exe..." -Level "INFO"
    $httpdConf = "$AppDir\apache\conf\httpd.conf"
    cmd.exe /c "`"$httpdExe`" -k install -n $ServiceName -f `"$httpdConf`" >nul 2>&1"

    $svc = Get-Service -Name $ServiceName -ErrorAction SilentlyContinue
    if (!$svc) {
        # Ambil pesan diagnosa Apache jika pendaftaran gagal
        $diag = & $httpdExe -t -f "$httpdConf" 2>&1
        throw "Gagal mendaftarkan Windows Service '$ServiceName'. Diagnosa Apache:`n$diag"
    }

    # Konfigurasi akun layanan ke NT AUTHORITY\LocalService (Least Privilege)
    Write-SipandaLog -Message "Mengonfigurasi layanan berjalan dengan akun 'NT AUTHORITY\LocalService'..." -Level "INFO"
    & sc.exe config $ServiceName obj= "NT AUTHORITY\LocalService" start= auto
    & sc.exe failure $ServiceName reset= 86400 actions= restart/5000/restart/5000/restart/10000

    # Jalankan layanan
    Start-ApacheService -ServiceName $ServiceName
}

function Stop-ApacheService {
    [CmdletBinding()]
    param (
        [string]$ServiceName = "SIPANDA-Web",
        [string]$AppDir = $null,
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi penghentian layanan $ServiceName." -Level "INFO"
        return
    }

    $svc = Get-Service -Name $ServiceName -ErrorAction SilentlyContinue
    if ($svc -and $svc.Status -eq "Running") {
        Write-SipandaLog -Message "Menghentikan layanan '$ServiceName'..." -Level "INFO"
        try {
            Stop-Service -Name $ServiceName -Force -ErrorAction SilentlyContinue
        } catch {
            & net.exe stop $ServiceName >$null 2>&1
        }
    }
}

function Start-ApacheService {
    [CmdletBinding()]
    param (
        [string]$ServiceName = "SIPANDA-Web",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi penyalaan layanan $ServiceName." -Level "INFO"
        return
    }

    Write-SipandaLog -Message "Memulai layanan '$ServiceName'..." -Level "INFO"
    try {
        Start-Service -Name $ServiceName -ErrorAction SilentlyContinue
    } catch {
        & net.exe start $ServiceName >$null 2>&1
    }

    # Verifikasi status
    Start-Sleep -Seconds 2
    $svc = Get-Service -Name $ServiceName -ErrorAction SilentlyContinue
    if ($svc -and $svc.Status -eq "Running") {
        Write-SipandaLog -Message "Layanan '$ServiceName' aktif dan berjalan (Running)." -Level "SUCCESS"
    } else {
        Write-SipandaLog -Message "Layanan '$ServiceName' belum berstatus Running. Periksa log Apache di apache/logs." -Level "WARN"
    }
}

function Uninstall-ApacheService {
    [CmdletBinding()]
    param (
        [string]$AppDir,
        [string]$ServiceName = "SIPANDA-Web",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Simulasi pencopotan layanan $ServiceName." -Level "INFO"
        return
    }

    foreach ($svcName in @($ServiceName, "SPION-Web")) {
        Stop-ApacheService -ServiceName $svcName -AppDir $AppDir
        $svc = Get-Service -Name $svcName -ErrorAction SilentlyContinue
        if ($svc) {
            if ($AppDir) {
                $httpdExe = "$AppDir\apache\bin\httpd.exe"
                if (Test-Path $httpdExe) {
                    try { & $httpdExe -k uninstall -n $svcName >$null 2>&1 } catch {}
                }
            }
            & sc.exe delete $svcName >$null 2>&1
        }
    }
    Write-SipandaLog -Message "Layanan '$ServiceName' berhasil dicopot dari sistem." -Level "SUCCESS"
}

