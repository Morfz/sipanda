<#
.SYNOPSIS
    Skrip Verifikasi & Audit Lingkungan VM Produksi SIPANDA
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Dijalankan oleh Administrator di mesin VM produksi untuk memverifikasi kesiapan
    dan kepatuhan pengerasan sistem:
    - Versi OS Windows (berdasarkan nomor build; build >= 22000 adalah Windows 11)
    - Status Windows Service SIPANDA-Web (status, akun LocalService, recovery actions)
    - Konfigurasi tugas terjadwal (SIPANDA-Scheduler & SIPANDA-Backup-Harian)
    - Port jaringan yang didengarkan (listening ports)
    - Versi biner Apache & PHP, serta konfigurasi php --ini
    - Permintaan HTTP ke / beserta header respons keamanan
    - Hak akses ACL folder data (database, logs, backups, storage)
    - Indeks basis data SQLite via 'php artisan db:table' untuk phone_logs, phones, employees
    - Pencarian kebocoran kata sandi di log dan penegakan APP_DEBUG=false
    Kepatuhan: Dilarang mencetak kata sandi atau isi berkas .env.
#>

[CmdletBinding()]
param (
    [string]$OutputFile = ""
)

# Tentukan lokasi output laporan (Default: Desktop pengguna aktif)
if ([string]::IsNullOrWhiteSpace($OutputFile)) {
    $desktopDir = [System.Environment]::GetFolderPath([System.Environment+SpecialFolder]::Desktop)
    if ([string]::IsNullOrWhiteSpace($desktopDir) -or -not (Test-Path $desktopDir)) {
        $desktopDir = $env:USERPROFILE + "\Desktop"
    }
    $OutputFile = Join-Path $desktopDir "LAPORAN-VERIFIKASI-VM.txt"
}

$reportLines = [System.Collections.Generic.List[string]]::new()

function Log-Line([string]$text = "") {
    Write-Host $text
    $reportLines.Add($text)
}

function Log-Header([string]$title) {
    Log-Line ""
    Log-Line "================================================================================"
    Log-Line " $title"
    Log-Line "================================================================================"
}

# Deteksi lokasi folder aplikasi & data
$scriptDir = $PSScriptRoot
$appDir = $null
if (Test-Path "$scriptDir\artisan") {
    $appDir = $scriptDir
} elseif (Test-Path "$scriptDir\..\artisan") {
    $appDir = (Resolve-Path "$scriptDir\..").Path
} elseif (Test-Path "C:\Program Files\SIPANDA\artisan") {
    $appDir = "C:\Program Files\SIPANDA"
} elseif (Test-Path "C:\Program Files\SPION\artisan") {
    $appDir = "C:\Program Files\SPION"
} else {
    $appDir = (Resolve-Path "$scriptDir\..\..").Path
}

$dataDir = "C:\SIPANDA-Data"
$datadirFile = Join-Path $appDir "datadir.txt"
if (Test-Path $datadirFile) {
    $readDataDir = (Get-Content $datadirFile -Raw).Trim()
    if (![string]::IsNullOrEmpty($readDataDir)) {
        $dataDir = $readDataDir
    }
} elseif (!(Test-Path $dataDir) -and (Test-Path "C:\SPION-Data")) {
    $dataDir = "C:\SPION-Data"
}

Log-Line "================================================================================"
Log-Line "          LAPORAN VERIFIKASI & AUDIT SISTEM VM PRODUKSI SIPANDA                "
Log-Line "             Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                 "
Log-Line "================================================================================"
Log-Line "Waktu Verifikasi : $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') WITA"
Log-Line "Nama Mesin Host  : $env:COMPUTERNAME"
Log-Line "Akun Pelaksana   : $env:USERNAME"
Log-Line "Direktori SIPANDA: $appDir"
Log-Line "Direktori Data   : $dataDir"

# 1. VERSI SISTEM OPERASI WINDOWS (Berdasarkan Nomor Build)
Log-Header "1. VERSI SISTEM OPERASI WINDOWS & ARSITEKTUR"
$osVersion = [System.Environment]::OSVersion.Version
$osBuild = $osVersion.Build
$is64Bit = [System.Environment]::Is64BitOperatingSystem

$rawProductName = "Windows"
try {
    $regKey = Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion" -ErrorAction SilentlyContinue
    if ($regKey -and $regKey.ProductName) {
        $rawProductName = $regKey.ProductName
    }
} catch {}

# Build >= 22000 adalah Windows 11 (21H2, 22H2, 23H2, 24H2)
$osFriendlyName = ""
if ($osBuild -ge 22000) {
    if ($rawProductName -match "Windows 10") {
        $osFriendlyName = $rawProductName -replace "Windows 10", "Windows 11"
    } else {
        $osFriendlyName = "Windows 11 ($rawProductName)"
    }
    $osClassification = "Windows 11 (Build >= 22000)"
} else {
    $osFriendlyName = $rawProductName
    $osClassification = "Windows 10 (Build < 22000)"
}

Log-Line "Nama OS Terdeteksi : $osFriendlyName"
Log-Line "Nomor Build OS     : $osBuild"
Log-Line "Klasifikasi Resmi  : $osClassification"
Log-Line "Arsitektur Sistem  : $(if ($is64Bit) { '64-bit (x64) - LULUS' } else { '32-bit (x86) - TIDAK DIDUKUNG' })"

# 2. STATUS WINDOWS SERVICE SIPANDA-WEB
Log-Header "2. LAYANAN WINDOWS SERVICE: SIPANDA-Web"
$svcName = "SIPANDA-Web"
$svcObj = Get-Service -Name $svcName -ErrorAction SilentlyContinue
if (!$svcObj) {
    $legacySvc = Get-Service -Name "SPION-Web" -ErrorAction SilentlyContinue
    if ($legacySvc) {
        $svcName = "SPION-Web"
        $svcObj = $legacySvc
    }
}

if ($svcObj) {
    Log-Line "Nama Layanan       : $svcName"
    Log-Line "Status Layanan     : $($svcObj.Status)"
    Log-Line "Tipe Startup       : $($svcObj.StartType)"
    
    # Query konfigurasi akun via sc qc
    $qcOut = & sc.exe qc $svcName 2>&1
    $accountLine = ($qcOut | Select-String -Pattern "SERVICE_START_NAME").ToString().Trim()
    Log-Line "Akun Layanan (QC)  : $accountLine"

    # Query konfigurasi kegagalan & pemulihan via sc qfailure
    $qfOut = & sc.exe qfailure $svcName 2>&1
    Log-Line "Konfigurasi Recovery :"
    foreach ($line in $qfOut) {
        if ($line -match "FAILURE_ACTIONS|REBOOT|COMMAND|RESET_PERIOD") {
            Log-Line "  $($line.Trim())"
        }
    }
} else {
    Log-Line "Status Layanan     : TIDAK TERPASANG / TIDAK DITEMUKAN"
    Log-Line "Catatan            : Layanan SIPANDA-Web belum didaftarkan di mesin ini."
}

# 3. TUGAS TERJADWAL (TASK SCHEDULER)
Log-Header "3. TUGAS TERJADWAL (TASK SCHEDULER: SIPANDA-Scheduler & SIPANDA-Backup-Harian)"
$tasks = @("SIPANDA-Scheduler", "SIPANDA-Backup-Harian", "SPION-Scheduler", "SPION-Backup-Harian")
foreach ($tName in $tasks) {
    Log-Line "[$tName]"
    $tOut = & schtasks.exe /query /tn $tName /v /fo list 2>&1
    if ($LASTEXITCODE -eq 0) {
        $userLine = ($tOut | Select-String -Pattern "Run As User|User:").ToString().Trim()
        $statusLine = ($tOut | Select-String -Pattern "Status:").ToString().Trim()
        $nextRunLine = ($tOut | Select-String -Pattern "Next Run Time:").ToString().Trim()
        $lastResultLine = ($tOut | Select-String -Pattern "Last Result:").ToString().Trim()
        Log-Line "  Status        : $statusLine"
        Log-Line "  Akun Pelaksana: $userLine"
        Log-Line "  Jadwal Berikut: $nextRunLine"
        Log-Line "  Hasil Terakhir: $lastResultLine"
    } else {
        Log-Line "  Tugas '$tName' tidak ditemukan di Windows Task Scheduler."
    }
}

# 4. PORT JARINGAN YANG DIDENGARKAN (LISTENING PORTS)
Log-Header "4. KETERSEDIAAN & STATUS PORT JARINGAN"
$appPort = 80
$confFile = Join-Path $appDir "apache\conf\httpd.conf"
if (Test-Path $confFile) {
    $listenMatch = Select-String -Path $confFile -Pattern "^\s*Listen\s+(\d+)"
    if ($listenMatch) {
        $appPort = [int]$listenMatch.Matches[0].Groups[1].Value
    }
}
Log-Line "Target Port SIPANDA : $appPort"

$portListening = $false
try {
    $conn = Get-NetTCPConnection -LocalPort $appPort -State Listen -ErrorAction SilentlyContinue
    if ($conn) {
        $portListening = $true
        Log-Line "Status Port $appPort    : AKTIF (LISTENING) oleh PID $($conn.OwningProcess)"
    }
} catch {}

if (-not $portListening) {
    # Fallback netstat
    $netstatOut = netstat -ano | Select-String -Pattern "LISTENING" | Select-String -Pattern ":$appPort\s"
    if ($netstatOut) {
        Log-Line "Status Port $appPort    : AKTIF (LISTENING)"
    } else {
        Log-Line "Status Port $appPort    : TIDAK DIDENGARKAN / TERHENTI"
    }
}

# 5. VERSI BINER APACHE & PHP, SERTA PHP --INI
Log-Header "5. VERSI RUNTIME: APACHE & PHP"
$apacheExe = Join-Path $appDir "apache\bin\httpd.exe"
if (-not (Test-Path $apacheExe)) {
    $httpdCmd = Get-Command httpd.exe -ErrorAction SilentlyContinue
    if ($httpdCmd) { $apacheExe = $httpdCmd.Source } else { $apacheExe = $null }
}
if ($apacheExe -and (Test-Path $apacheExe)) {
    $httpdVer = & $apacheExe -v 2>&1
    Log-Line "Apache Version     : $($httpdVer[0])"
} else {
    Log-Line "Apache Version     : Biner httpd.exe belum terpasang di direktori aplikasi"
}

$phpExe = Join-Path $appDir "php\php.exe"
if (-not (Test-Path $phpExe)) {
    $phpCmd = Get-Command php -ErrorAction SilentlyContinue
    if ($phpCmd) { $phpExe = $phpCmd.Source } else { $phpExe = "php.exe" }
}
$phpVer = & $phpExe -v 2>&1
if ($phpVer) {
    Log-Line "PHP CLI Version    : $($phpVer[0])"
} else {
    Log-Line "PHP CLI Version    : Biner php.exe tidak ditemukan"
}

Log-Line "Keluaran 'php --ini' :"
$phpIniOut = & $phpExe --ini 2>&1
foreach ($line in $phpIniOut) {
    Log-Line "  $line"
}

# 6. PERMINTAAN HTTP KE / BESERTA HEADER RESPONS
Log-Header "6. PERMINTAAN HTTP KE / & HEADER RESPONS KEAMANAN"
$testUrl = "http://127.0.0.1:$appPort/"
try {
    $response = Invoke-WebRequest -Uri $testUrl -UseBasicParsing -MaximumRedirection 0 -ErrorAction SilentlyContinue
    Log-Line "HTTP Target URI    : $testUrl"
    Log-Line "Status Code        : $($response.StatusCode) $($response.StatusDescription)"
    Log-Line "Header Respons Keamanan:"
    $headers = $response.Headers
    foreach ($key in $headers.Keys) {
        Log-Line "  $($key): $($headers[$key])"
    }
} catch {
    if ($_.Exception.Response) {
        $resp = $_.Exception.Response
        Log-Line "HTTP Target URI    : $testUrl"
        Log-Line "Status Code        : $([int]$resp.StatusCode) $($resp.StatusCode)"
        Log-Line "Header Respons:"
        foreach ($k in $resp.Headers.AllKeys) {
            Log-Line "  $($k): $($resp.Headers[$k])"
        }
    } else {
        Log-Line "HTTP Request Gagal : Layanan web lokal tidak merespons di $testUrl ($($_.Exception.Message))"
    }
}

# 7. HAK AKSES ACL FOLDER DATA
Log-Header "7. HAK AKSES SISTEM BERKAS (ACL) FOLDER DATA"
if (Test-Path $dataDir -ErrorAction SilentlyContinue) {
    Log-Line "Direktori Data : $dataDir"
    $aclOut = & icacls.exe $dataDir 2>&1
    foreach ($l in $aclOut) {
        $lineText = "$l"
        if (![string]::IsNullOrWhiteSpace($lineText)) {
            Log-Line "  $($lineText.Trim())"
        }
    }
} else {
    Log-Line "Direktori Data : $dataDir (TIDAK DITEMUKAN)"
}

# 8. INDEKS BASIS DATA (PHP ARTISAN DB:TABLE)
Log-Header "8. INDEKS BASIS DATA SQLITE (php artisan db:table)"
$tables = @("phone_logs", "phones", "employees")
$artisanPath = Join-Path $appDir "artisan"
if (Test-Path $artisanPath) {
    foreach ($tbl in $tables) {
        Log-Line "--- Tabel: $tbl ---"
        $dbTableOut = & $phpExe $artisanPath db:table $tbl 2>&1
        $capturingIndexes = $false
        foreach ($line in $dbTableOut) {
            if ($line -match "Index|Indexes|Key|Unique") {
                $capturingIndexes = $true
            }
            if ($capturingIndexes -or $line -match "Total Columns|Total Records") {
                Log-Line "  $line"
            }
        }
        if (-not $capturingIndexes) {
            # Tampilkan 15 baris pertama deskripsi tabel
            $dbTableOut | Select-Object -First 15 | ForEach-Object { Log-Line "  $_" }
        }
    }
} else {
    Log-Line "Berkas artisan tidak ditemukan di $artisanPath"
}

# 9. AUDIT KEAMANAN LOG & PENEGAKAN APP_DEBUG=FALSE
Log-Header "9. AUDIT KEAMANAN LOG & PENEGAKAN KONFIGURASI PRODUKSI"
# Cek APP_DEBUG di berkas .env (Dilarang menampilkan isi .env penuh)
$envPath = Join-Path $appDir ".env"
if (Test-Path $envPath) {
    $envContent = Get-Content $envPath -Raw
    if ($envContent -match "APP_DEBUG\s*=\s*false") {
        Log-Line "[LULUS] Nilai APP_DEBUG=false terverifikasi aman untuk lingkungan produksi."
    } elseif ($envContent -match "APP_DEBUG\s*=\s*true") {
        Log-Line "[PERINGATAN KRITIS] APP_DEBUG=true terdeteksi! Segera ubah menjadi false demi mencegah kebocoran debug stack trace."
    } else {
        Log-Line "[INFO] APP_DEBUG tidak secara eksplisit ditemukan di .env."
    }

    if ($envContent -match "APP_ENV\s*=\s*production") {
        Log-Line "[LULUS] Nilai APP_ENV=production terverifikasi."
    } else {
        Log-Line "[PERINGATAN] Nilai APP_ENV bukan production."
    }
} else {
    Log-Line "[INFO] Berkas .env tidak ditemukan di $envPath."
}

# Audit pencarian kata sandi di seluruh berkas log
$logDir = Join-Path $dataDir "logs"
$suspiciousPatterns = @("Password123!", "password123", "superadmin123", "secret123")
$leakFound = $false

if (Test-Path $logDir -ErrorAction SilentlyContinue) {
    $logFiles = Get-ChildItem -Path $logDir -Filter "*.log" -File -Recurse -ErrorAction SilentlyContinue
    Log-Line "Memeriksa $($logFiles.Count) berkas log di $logDir terhadap residu kata sandi uji..."
    foreach ($lf in $logFiles) {
        foreach ($pattern in $suspiciousPatterns) {
            $matches = Select-String -Path $lf.FullName -Pattern $pattern -SimpleMatch -ErrorAction SilentlyContinue
            if ($matches) {
                $leakFound = $true
                Log-Line "[PERINGATAN KRITIS] Terdeteksi residu kata sandi uji di: $($lf.Name) (Baris $($matches[0].LineNumber))"
            }
        }
    }
    if (-not $leakFound) {
        Log-Line "[LULUS] Audit Log Bersih: Tidak ditemukan residu kata sandi uji di seluruh berkas log."
    }
} else {
    Log-Line "[INFO] Direktori log belum tersedia di $logDir."
}

Log-Line ""
Log-Line "================================================================================"
Log-Line "                    RINGKASAN AUDIT KESIAPAN VM                                 "
Log-Line "================================================================================"
Log-Line "Laporan audit lengkap telah disimpan ke: $OutputFile"
Log-Line "================================================================================"

# Tulis berkas ke Desktop / OutputFile
try {
    $outputDir = Split-Path -Parent $OutputFile
    if (-not (Test-Path $outputDir)) {
        New-Item -ItemType Directory -Path $outputDir -Force | Out-Null
    }
    [System.IO.File]::WriteAllLines($OutputFile, $reportLines)
    Write-Host ""
    Write-Host "Laporan verifikasi VM berhasil dibuat di: $OutputFile" -ForegroundColor Green
} catch {
    Write-Host "Gagal menyimpan laporan ke '$OutputFile': $($_.Exception.Message)" -ForegroundColor Red
}
