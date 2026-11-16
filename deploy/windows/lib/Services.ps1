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

    if (!(Test-Path $httpdExe)) {
        throw "Biner Apache httpd.exe tidak ditemukan di: $httpdExe"
    }

    Write-SipandaLog -Message "Menyiapkan dan mendaftarkan Windows Service '$ServiceName'..." -Level "INFO"

    # Hentikan dan copot layanan lama jika ada (termasuk warisan SPION-Web)
    Stop-ApacheService -ServiceName $ServiceName -AppDir $AppDir
    Stop-ApacheService -ServiceName "SPION-Web" -AppDir $AppDir

    & $httpdExe -k uninstall -n $ServiceName 2>&1 | Out-Null
    & $httpdExe -k uninstall -n "SPION-Web" 2>&1 | Out-Null

    # Pasang layanan baru
    Write-SipandaLog -Message "Memasang layanan Apache via httpd.exe..." -Level "INFO"
    & $httpdExe -k install -n $ServiceName | Out-Null

    # Konfigurasi akun layanan ke NT AUTHORITY\LocalService (Least Privilege)
    Write-SipandaLog -Message "Mengonfigurasi layanan berjalan dengan akun 'NT AUTHORITY\LocalService'..." -Level "INFO"
    & sc.exe config $ServiceName obj= "NT AUTHORITY\LocalService" password= "" start= auto | Out-Null
    & sc.exe failure $ServiceName reset= 86400 actions= restart/5000/restart/5000/restart/10000 | Out-Null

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

    Write-SipandaLog -Message "Menghentikan layanan '$ServiceName'..." -Level "INFO"
    & net.exe stop $ServiceName 2>&1 | Out-Null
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
    & net.exe start $ServiceName 2>&1 | Out-Null

    # Verifikasi status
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

    Stop-ApacheService -ServiceName $ServiceName
    Stop-ApacheService -ServiceName "SPION-Web"

    if ($AppDir) {
        $httpdExe = "$AppDir\apache\bin\httpd.exe"
        if (Test-Path $httpdExe) {
            & $httpdExe -k uninstall -n $ServiceName 2>&1 | Out-Null
            & $httpdExe -k uninstall -n "SPION-Web" 2>&1 | Out-Null
        }
    }

    & sc.exe delete $ServiceName 2>&1 | Out-Null
    & sc.exe delete "SPION-Web" 2>&1 | Out-Null
    Write-SipandaLog -Message "Layanan '$ServiceName' berhasil dicopot dari sistem." -Level "SUCCESS"
}

