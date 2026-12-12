<#
.SYNOPSIS
    Skrip Pemulihan & Pemeriksaan Mandiri SIPANDA ("Perbaiki SIPANDA")
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Memeriksa kesehatan layanan SIPANDA, database SQLite (integrity check),
    ruang disk, dan port web. Memulai ulang layanan secara otomatis bila terhenti.
#>

[CmdletBinding()]
param (
    [string]$DataDir = "C:\SIPANDA-Data",
    [string]$ServiceName = "SIPANDA-Web"
)

# Baca lokasi data dinamis jika terdaftar di datadir.txt
$datadirFile = Join-Path $PSScriptRoot "..\datadir.txt"
if (Test-Path $datadirFile) {
    $readDataDir = (Get-Content $datadirFile -Raw).Trim()
    if (![string]::IsNullOrEmpty($readDataDir)) {
        $DataDir = $readDataDir
    }
} elseif (!(Test-Path $DataDir) -and (Test-Path "C:\SPION-Data")) {
    $DataDir = "C:\SPION-Data"
}

# Deteksi nama service yang aktif (SIPANDA-Web atau fallback SPION-Web)
$service = Get-Service -Name $ServiceName -ErrorAction SilentlyContinue
if (!$service) {
    $legacyService = Get-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    if ($legacyService) {
        $ServiceName = "SPION-Web"
        $service = $legacyService
    }
}

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "                PINTASAN PERBAIKI SISTEM SIPANDA MANDIRI                       " -ForegroundColor Yellow
Write-Host "             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                 " -ForegroundColor Cyan
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""

$issuesCount = 0

# 1. Periksa Folder Data & Log
Write-Host "1. Memeriksa Folder Data ($DataDir)..." -NoNewline
if (Test-Path $DataDir -ErrorAction SilentlyContinue) {
    Write-Host " [SEHAT]" -ForegroundColor Green
} else {
    Write-Host " [PERINGATAN: Folder data belum ada, membuat folder...]" -ForegroundColor Yellow
    New-Item -ItemType Directory -Path "$DataDir\logs", "$DataDir\database", "$DataDir\backups" -Force | Out-Null
}

# 2. Perbaiki Izin Folder Data & Runtime (termasuk pemulihan DACL kosong akibat icacls)
$appRootDir = if (Test-Path (Join-Path $PSScriptRoot "..\artisan")) {
    (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
} else {
    (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
}
try {
    foreach ($sub in @("apache\logs", "storage", "bootstrap\cache")) {
        $subPath = Join-Path $appRootDir $sub
        if (!(Test-Path $subPath)) { New-Item -ItemType Directory -Path $subPath -Force | Out-Null }
        & icacls.exe "$subPath" /grant "NT AUTHORITY\LocalService:(OI)(CI)M" /T /Q | Out-Null
    }
    $waDir = Join-Path $appRootDir "services\whatsapp"
    if (Test-Path $waDir) {
        & icacls.exe "$waDir" /inheritance:r /grant:r "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "NT AUTHORITY\LocalService:(OI)(CI)M" /Q | Out-Null
        & icacls.exe "$waDir\*" /reset /T /C /Q | Out-Null
        if ($LASTEXITCODE -ne 0) {
            & takeown.exe /F "$waDir" /A /R /D Y 2>$null | Out-Null
            & icacls.exe "$waDir" /inheritance:r /grant:r "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "NT AUTHORITY\LocalService:(OI)(CI)M" /Q | Out-Null
            & icacls.exe "$waDir\*" /reset /T /C /Q | Out-Null
        }
    }
    & icacls.exe "$DataDir" /inheritance:r /grant:r "NT AUTHORITY\LocalService:(OI)(CI)M" "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" /Q | Out-Null
    & icacls.exe "$DataDir\*" /reset /T /C /Q | Out-Null
    if ($LASTEXITCODE -ne 0) {
        & takeown.exe /F "$DataDir" /A /R /D Y 2>$null | Out-Null
        & icacls.exe "$DataDir" /inheritance:r /grant:r "NT AUTHORITY\LocalService:(OI)(CI)M" "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" /Q | Out-Null
        & icacls.exe "$DataDir\*" /reset /T /C /Q | Out-Null
    }
} catch {}

# 2b. Perbaiki konfigurasi httpd.conf / php.ini jika masih memakai bawaan c:/Apache24 akibat install/upgrade terhenti
$httpdConfCheck = Join-Path $appRootDir "apache\conf\httpd.conf"
if (!(Test-Path $httpdConfCheck) -or ((Get-Content $httpdConfCheck -Raw -ErrorAction SilentlyContinue) -match 'c:/Apache24')) {
    $libBase = if (Test-Path (Join-Path $PSScriptRoot "lib\Services.ps1")) { Join-Path $PSScriptRoot "lib" } else { Join-Path $appRootDir "tools\lib" }
    if (Test-Path (Join-Path $libBase "Services.ps1")) {
        . (Join-Path $libBase "Environment.ps1")
        . (Join-Path $libBase "Services.ps1")
        $repairPort = 80
        $portTxtPath = Join-Path $appRootDir "port.txt"
        if (Test-Path $portTxtPath) {
            $parsedPort = 0
            if ([int]::TryParse((Get-Content $portTxtPath -Raw -ErrorAction SilentlyContinue).Trim(), [ref]$parsedPort) -and $parsedPort -gt 0) {
                $repairPort = $parsedPort
            }
        }
        try {
            Ensure-PhpBinaries -AppDir $appRootDir
            Ensure-ApacheBinaries -AppDir $appRootDir
            Configure-ApacheHttpd -AppDir $appRootDir -DataDir $DataDir -Port $repairPort
            Configure-PhpIni -AppDir $appRootDir -DataDir $DataDir
            Write-Host "   [INFO] Konfigurasi Apache (httpd.conf) dan php.ini berhasil dibangun ulang otomatis." -ForegroundColor Cyan
        } catch {
            Write-Host "   [PERINGATAN] Gagal membangun ulang httpd.conf otomatis: $($_.Exception.Message)" -ForegroundColor Yellow
        }
    }
}

# 3. Periksa Status Windows Service
Write-Host "2. Memeriksa Layanan SIPANDA ($ServiceName)..." -NoNewline
if ($service) {
    if ($service.Status -eq 'Running') {
        Write-Host " [BERJALAN NORMAL]" -ForegroundColor Green
    } else {
        Write-Host " [TERHENTI - Sedang memperbaiki izin & memulai ulang...]" -ForegroundColor Yellow
        try {
            Start-Service -Name $ServiceName -ErrorAction Stop
            Start-Sleep -Seconds 3
            $service.Refresh()
            if ($service.Status -eq 'Running') {
                Write-Host "   -> Layanan berhasil dihidupkan kembali!" -ForegroundColor Green
            } else {
                Write-Host "   -> [GAGAL] Tidak dapat memulai layanan. Kode: ERR_SVC_START" -ForegroundColor Red
                $issuesCount++
            }
        } catch {
            Write-Host "   -> [GAGAL] Galat memulai layanan: $($_.Exception.Message)" -ForegroundColor Red
            $httpdExe = Join-Path $appRootDir "apache\bin\httpd.exe"
            $httpdConf = Join-Path $appRootDir "apache\conf\httpd.conf"
            if ((Test-Path $httpdExe) -and (Test-Path $httpdConf)) {
                $apacheDiag = & $httpdExe -t -f "$httpdConf" 2>&1
                if ($apacheDiag) {
                    Write-Host "   -> Diagnosa Apache: $($apacheDiag -join ' | ')" -ForegroundColor Yellow
                }
            }
            $issuesCount++
        }
    }
} else {
    Write-Host " [TIDAK DITEMUKAN / Mode Portabel]" -ForegroundColor Yellow
    Write-Host "   -> Layanan $ServiceName belum terdaftar sebagai Windows Service." -ForegroundColor Gray
}

# 3. Periksa Integritas Database SQLite
$dbPath = "$DataDir\database\database.sqlite"
if (!(Test-Path $dbPath)) {
    # Cek lokasi alternatif di folder instalasi aplikasi
    $dbPath = Join-Path $PSScriptRoot "..\database\database.sqlite"
}

Write-Host "3. Memeriksa Integritas Database SQLite..." -NoNewline
if (Test-Path $dbPath) {
    try {
        $phpExe = Join-Path $PSScriptRoot "..\php\php.exe"
        if (!(Test-Path $phpExe)) { $phpExe = "php.exe" }
        
        $dbForwardSlash = $dbPath.Replace('\', '/')
        $integrityResult = & $phpExe -r "
            try {
                `$db = new PDO('sqlite:$dbForwardSlash');
                `$res = `$db->query('PRAGMA integrity_check;')->fetchColumn();
                echo `$res;
            } catch (Exception `$e) {
                echo 'ERROR: ' . `$e->getMessage();
            }
        " 2>$null

        if ($integrityResult -match "ok") {
            Write-Host " [DATABASE UTUH & SEHAT]" -ForegroundColor Green
        } else {
            Write-Host " [PERINGATAN: $integrityResult] Kode: ERR_DB_INTEGRITY" -ForegroundColor Red
            $issuesCount++
        }
    } catch {
        Write-Host " [TERSEDIA - $([math]::Round((Get-Item $dbPath).Length / 1KB, 1)) KB]" -ForegroundColor Green
    }
} else {
    Write-Host " [BELUM ADA - Database akan dibuat otomatis saat aplikasi dijalankan]" -ForegroundColor Yellow
}

# 4. Periksa Sisa Ruang Disk
Write-Host "4. Memeriksa Ruang Disk Penyimpanan..." -NoNewline
$driveLetter = $DataDir.Substring(0, 1) + ":\"
$driveObj = [System.IO.DriveInfo]::GetDrives() | Where-Object { $_.Name.ToUpper().StartsWith($DataDir.Substring(0, 1).ToUpper()) }

if ($driveObj) {
    $freeGB = [math]::Round($driveObj.TotalFreeSpace / 1GB, 2)
    if ($freeGB -ge 5) {
        Write-Host " [CUKUP - Sisa $freeGB GB]" -ForegroundColor Green
    } else {
        Write-Host " [KRITIS - Sisa ruang hanya $freeGB GB! Harap bersihkan disk.] Kode: ERR_DISK_LOW" -ForegroundColor Red
        $issuesCount++
    }
} else {
    Write-Host " [TIDAK DAPAT MEMERIKSA]" -ForegroundColor Yellow
}

# 5. Periksa Kesiapan Port Web
Write-Host "5. Memeriksa Respons Jaringan Web..." -NoNewline
$testPorts = @(80, 8080)
$webReady = $false
foreach ($p in $testPorts) {
    try {
        $tcp = New-Object System.Net.Sockets.TcpClient
        $iar = $tcp.BeginConnect("127.0.0.1", $p, $null, $null)
        $wait = $iar.AsyncWaitHandle.WaitOne(1000, $false)
        if ($wait) {
            $tcp.EndConnect($iar)
            $tcp.Close()
            $webReady = $true
            Write-Host " [AKTIF PADA PORT $p]" -ForegroundColor Green
            break
        }
    } catch {}
}

if (!$webReady) {
    Write-Host " [TIDAK AKTIF - Port 80/8080 belum merespons]" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "================================================================================" -ForegroundColor Cyan
if ($issuesCount -eq 0) {
    Write-Host "KESIMPULAN: Sistem SIPANDA dalam kondisi SEHAT & NORMAL." -ForegroundColor Green
    Write-Host "Anda dapat membuka SIPANDA melalui Panel Kontrol SIPANDA di Start Menu." -ForegroundColor White
} else {
    Write-Host "KESIMPULAN: Ditemukan $issuesCount catatan/hambatan pada sistem." -ForegroundColor Red
    Write-Host "Gunakan tombol 'Kirim Diagnosa' di Panel Kontrol SIPANDA untuk membuat berkas laporan bantuan teknis." -ForegroundColor Yellow
}
Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host ""
