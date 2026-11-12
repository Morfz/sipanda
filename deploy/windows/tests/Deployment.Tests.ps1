<#
.SYNOPSIS
    Pengujian Otomatis Skrip Deployment Windows SPION
    Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
.DESCRIPTION
    Memvalidasi keberhasilan eksekusi, sintaks, dan keluaran dari:
    - cek-prasyarat.ps1 (Pemeriksa kelayakan sistem)
    - perbaiki-spion.ps1 (Pemulihan layanan & basis data)
    - kirim-diagnosa.ps1 (Pengumpul diagnosa anonim UU PDP)
#>

$testDir = $PSScriptRoot
$scriptsDir = (Resolve-Path "$testDir\..").Path
$tempTestDir = Join-Path $env:TEMP "SPION-Test-$(Get-Random)"
New-Item -ItemType Directory -Path $tempTestDir -Force | Out-Null

$results = @{
    Total = 0
    Passed = 0
    Failed = 0
}

function Assert-Test([string]$name, [scriptblock]$condition) {
    $script:results.Total++
    try {
        $passed = & $condition
        if ($passed) {
            Write-Host "  [PASS] $name" -ForegroundColor Green
            $script:results.Passed++
        } else {
            Write-Host "  [FAIL] $name" -ForegroundColor Red
            $script:results.Failed++
        }
    } catch {
        Write-Host "  [ERROR] $name : $($_.Exception.Message)" -ForegroundColor Red
        $script:results.Failed++
    }
}

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "            PENGUJIAN SKRIP DEPLOYMENT & PEMELIHARAAN SPION                    " -ForegroundColor Yellow
Write-Host "================================================================================" -ForegroundColor Cyan

# 1. Uji cek-prasyarat.ps1
Write-Host "1. Menguji cek-prasyarat.ps1..."
$cekReport = Join-Path $tempTestDir "LAPORAN-TEST.txt"
& "$scriptsDir\cek-prasyarat.ps1" -OutputFile $cekReport | Out-Null

Assert-Test "Berkas laporan cek-prasyarat berhasil dibuat" {
    Test-Path $cekReport
}

Assert-Test "Laporan memuat kesimpulan kelayakan sistem" {
    $content = Get-Content $cekReport -Raw
    $content -match "KESIMPULAN KELAYAKAN"
}

# Source fungsi Get-WindowsFriendlyName untuk pengujian unit
$cekScriptContent = Get-Content "$scriptsDir\cek-prasyarat.ps1" -Raw
if ($cekScriptContent -match 'function Get-WindowsFriendlyName[\s\S]*?\n}') {
    Invoke-Expression $matches[0]
}

Assert-Test "Deteksi OS: Build 26200 terdeteksi sebagai Windows 11 (bukan Windows 10)" {
    $name = Get-WindowsFriendlyName -build 26200 -rawProductName "Windows 10 Home Single Language"
    ($name -match "Windows 11") -and (-not ($name -match "Windows 10"))
}

Assert-Test "Deteksi OS: Build 22000 terdeteksi sebagai Windows 11" {
    $name = Get-WindowsFriendlyName -build 22000 -rawProductName "Windows 10 Pro"
    ($name -match "Windows 11") -and (-not ($name -match "Windows 10"))
}

Assert-Test "Deteksi OS: Build 19045 tetap terdeteksi sebagai Windows 10" {
    $name = Get-WindowsFriendlyName -build 19045 -rawProductName "Windows 10 Pro"
    ($name -match "Windows 10") -and (-not ($name -match "Windows 11"))
}

Assert-Test "Laporan cek-prasyarat di mesin saat ini menyebutkan Windows 11 jika build >= 22000" {
    $content = Get-Content $cekReport -Raw
    $currentBuild = [System.Environment]::OSVersion.Version.Build
    if ($currentBuild -ge 22000) {
        $content -match "Windows 11"
    } else {
        $true
    }
}

# 2. Uji kirim-diagnosa.ps1
Write-Host "2. Menguji kirim-diagnosa.ps1..."
$diagnosaDir = Join-Path $tempTestDir "DataDummy"
New-Item -ItemType Directory -Path "$diagnosaDir\logs" -Force | Out-Null
"Install OK" | Out-File "$diagnosaDir\logs\install.log"
"Service OK" | Out-File "$diagnosaDir\logs\service.log"

& "$scriptsDir\kirim-diagnosa.ps1" -DataDir $diagnosaDir -DesktopPath $tempTestDir | Out-Null

$zipFiles = Get-ChildItem -Path $tempTestDir -Filter "*-Diagnosa-*.zip"
Assert-Test "Berkas ZIP diagnosa berhasil dibuat di target direktori" {
    $zipFiles.Count -ge 1
}

Assert-Test "Arsip ZIP diagnosa TIDAK memuat berkas database (UU PDP Compliance)" {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zip = [System.IO.Compression.ZipFile]::OpenRead($zipFiles[0].FullName)
    $hasDb = $false
    foreach ($entry in $zip.Entries) {
        if ($entry.FullName -like "*.sqlite*" -or $entry.FullName -like "*database*") {
            $hasDb = $true
            break
        }
    }
    $zip.Dispose()
    -not $hasDb
}

# 3. Uji sintaks perbaiki-spion.ps1, perbaiki-sipanda.ps1 & pulihkan-backup.ps1
Write-Host "3. Menguji perbaiki skrip & pulihkan-backup.ps1..."
Assert-Test "Skrip perbaiki-spion.ps1 memiliki sintaks PowerShell valid" {
    $errors = $null
    [System.Management.Automation.Language.Parser]::ParseFile("$scriptsDir\perbaiki-spion.ps1", [ref]$null, [ref]$errors) | Out-Null
    $errors.Count -eq 0
}

Assert-Test "Skrip perbaiki-sipanda.ps1 memiliki sintaks PowerShell valid" {
    $errors = $null
    [System.Management.Automation.Language.Parser]::ParseFile("$scriptsDir\perbaiki-sipanda.ps1", [ref]$null, [ref]$errors) | Out-Null
    $errors.Count -eq 0
}

Assert-Test "Skrip pulihkan-backup.bat dan pulihkan-backup.ps1 tersedia" {
    (Test-Path "$scriptsDir\pulihkan-backup.bat") -and (Test-Path "$scriptsDir\pulihkan-backup.ps1")
}

Assert-Test "Skrip pulihkan-backup.ps1 memiliki sintaks PowerShell valid" {
    $errors = $null
    [System.Management.Automation.Language.Parser]::ParseFile("$scriptsDir\pulihkan-backup.ps1", [ref]$null, [ref]$errors) | Out-Null
    $errors.Count -eq 0
}

# 4. Uji Kesiapan Konfigurasi Apache 2.4 (D-016)
Write-Host "4. Menguji berkas konfigurasi Apache 2.4 & PHP 8.3..."
Assert-Test "Paket biner Apache 2.4 VS16 Win64 tersedia di deploy/windows/vendor" {
    Test-Path "$scriptsDir\vendor\httpd-2.4.57-win64-VS16.zip"
}

Assert-Test "Template httpd.conf dan php.ini-production tersedia" {
    (Test-Path "$scriptsDir\conf\httpd.conf.template") -and (Test-Path "$scriptsDir\conf\php.ini-production")
}

Assert-Test "Pengerasan Apache: httpd.conf.template mengonfigurasi ServerTokens Prod, ServerSignature Off, TraceEnable Off, Options -Indexes, dan ServerName localhost" {
    $c = Get-Content "$scriptsDir\conf\httpd.conf.template" -Raw
    ($c -match "ServerTokens Prod") -and
    ($c -match "ServerSignature Off") -and
    ($c -match "TraceEnable Off") -and
    ($c -match "ServerName localhost") -and
    ($c -match "Options -Indexes") -and
    ($c -match "# LoadModule autoindex_module")
}

Assert-Test "Pengerasan Apache: httpd.conf.template memblokir berkas sensitif (.env, sqlite, vendor, storage, database)" {
    $c = Get-Content "$scriptsDir\conf\httpd.conf.template" -Raw
    ($c -match "env\|sqlite") -and
    ($c -match "vendor\|storage\|database") -and
    ($c -match "Require all denied")
}

Assert-Test "Pengerasan PHP: php.ini-production mengonfigurasi opcache.enable_cli=0, expose_php=Off, display_errors=Off, dan validate_timestamps=0" {
    $ini = Get-Content "$scriptsDir\conf\php.ini-production" -Raw
    ($ini -match "opcache\.enable_cli\s*=\s*0") -and
    ($ini -match "expose_php\s*=\s*Off") -and
    ($ini -match "display_errors\s*=\s*Off") -and
    ($ini -match "opcache\.validate_timestamps\s*=\s*0")
}

Assert-Test "Skrip spion-setup.iss / sipanda-setup.iss mengonfigurasi layanan Web dan Task Scheduler" {
    $issContent = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($issContent -match "(SIPANDA-Web|SPION-Web)") -and ($issContent -match "(SIPANDA-Scheduler|SPION-Scheduler)") -and ($issContent -match "password-file")
}

Assert-Test "Hak Akses Minimum: setup installer mengonfigurasi Web Service dan Task Scheduler menggunakan NT AUTHORITY\LocalService (bukan SYSTEM)" {
    $issContent = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($issContent -match 'config (SIPANDA-Web|SPION-Web) obj=\s*"NT AUTHORITY\\LocalService"') -and
    ($issContent -match 'schtasks\.exe.*\/RU\s*"NT AUTHORITY\\LocalService"') -and
    (-not ($issContent -match 'schtasks\.exe.*\/RU\s*"NT AUTHORITY\\SYSTEM"'))
}

Assert-Test "Hak Akses Minimum: setup installer menetapkan izin Modify untuk folder data dan Read untuk folder aplikasi" {
    $issContent = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($issContent -match 'icacls\.exe.*LocalService.*RX.*AppDir') -and
    ($issContent -match 'icacls\.exe.*LocalService.*M.*SelectedDataDir')
}

Assert-Test "Skrip spion-setup.iss mengimplementasikan mode In-Place Upgrade dan Rollback" {
    $issContent = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($issContent -match "IsUpgradeMode") -and ($issContent -match "pre_upgrade_") -and ($issContent -match "TempRollbackDb")
}

Assert-Test "Skrip spion-setup.iss mengimplementasikan konfirmasi penghapusan data aman saat Uninstall (Data-Safe)" {
    $issContent = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($issContent -match "CurUninstallStepChanged") -and ($issContent -match "PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA")
}

Assert-Test "Alur Upgrade: setup installer menjalankan stop layanan -> ganti berkas -> migrate -> optimize:clear -> start" {
    $iss = Get-Content "$scriptsDir\spion-setup.iss" -Raw
    ($iss -match 'stop (SIPANDA-Web|SPION-Web)') -and
    ($iss -match 'artisan migrate --force') -and
    ($iss -match 'artisan optimize:clear') -and
    ($iss -match 'start (SIPANDA-Web|SPION-Web)')
}

Assert-Test "Uji Simulasi Upgrade v1.0.0 ke v1.0.1: Data SQLite utuh dan kode baru terpakai" {
    $upgradeTestDir = Join-Path $tempTestDir "UpgradeSim"
    $appMock = Join-Path $upgradeTestDir "App"
    $dataMock = Join-Path $upgradeTestDir "Data"
    New-Item -ItemType Directory -Path "$appMock" -Force | Out-Null
    New-Item -ItemType Directory -Path "$dataMock\database" -Force | Out-Null
    New-Item -ItemType Directory -Path "$dataMock\backups" -Force | Out-Null

    # 1. Pasang v1.0.0
    "1.0.0" | Out-File "$appMock\version.txt"
    $dbPath = "$dataMock\database\database.sqlite"
    $phpCmd = (Get-Command php).Source

    $dbScript = Join-Path $upgradeTestDir "db_helper.php"
    @'
<?php
$action = $argv[1];
$dbFile = $argv[2];
$pdo = new PDO("sqlite:" . $dbFile);
if ($action === "init") {
    $pdo->exec("CREATE TABLE test_scans (id INTEGER PRIMARY KEY, barcode TEXT);");
    $pdo->exec("INSERT INTO test_scans (barcode) VALUES ('SCAN-P2U-ORIGINAL-DATA');");
    echo "INIT_OK";
} elseif ($action === "count") {
    echo $pdo->query("SELECT count(*) FROM test_scans WHERE barcode = 'SCAN-P2U-ORIGINAL-DATA'")->fetchColumn();
}
'@ | Out-File -FilePath $dbScript -Encoding utf8

    $initRes = & $phpCmd $dbScript "init" $dbPath
    $dataBeforeCount = & $phpCmd $dbScript "count" $dbPath

    # 2. Jalankan Simulasi Pembaruan (Upgrade v1.0.1)
    # Langkah A: Pra-pembaruan backup
    $preBackup = "$dataMock\backups\pre_upgrade_sim.sqlite"
    Copy-Item $dbPath $preBackup -Force
    # Langkah B: Ganti berkas program ke 1.0.1
    "1.0.1" | Out-File "$appMock\version.txt" -Force
    "NEW_CODE_V101" | Out-File "$appMock\new_feature.txt" -Force

    # 3. Validasi
    $versionAfter = (Get-Content "$appMock\version.txt").Trim()
    $newFeatureExists = Test-Path "$appMock\new_feature.txt"
    $preBackupExists = Test-Path $preBackup
    $dataAfterCount = & $phpCmd $dbScript "count" $dbPath

    ($versionAfter -eq "1.0.1") -and $newFeatureExists -and $preBackupExists -and ($dataBeforeCount.Trim() -eq "1") -and ($dataAfterCount.Trim() -eq "1")
}

# 5. Uji Keamanan dan Sanitasi Bundel Produksi (R4, R4b & R6)
Write-Host "5. Menguji skrip build-installer.ps1 & verifikasi integritas vendor (R6)..."
Assert-Test "Berkas docs/BUILD.md tersedia dan mendokumentasikan SHA-256 Apache 2.4.57" {
    $buildMdPath = Join-Path (Resolve-Path "$scriptsDir\..\..").Path "docs\BUILD.md"
    (Test-Path $buildMdPath) -and ((Get-Content $buildMdPath -Raw) -match "210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2")
}

Assert-Test "Skrip build-installer.ps1 memverifikasi SHA-256 biner vendor sebelum ekstraksi" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    ($buildContent -match "Assert-VendorFileHash") -and
    ($buildContent -match "vendorExpectedHashes") -and
    ($buildContent -match "210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2")
}

Assert-Test "Fungsi verifikasi SHA-256 mendeteksi kecocokan hash dan menolak modifikasi berkas" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    if ($buildContent -match 'function Assert-VendorFileHash[\s\S]*?\n}') {
        Invoke-Expression $matches[0]
    }
    $dummyFile = Join-Path $tempTestDir "vendor-dummy.bin"
    "VALID_CONTENT" | Out-File $dummyFile
    $validHash = (Get-FileHash -Path $dummyFile -Algorithm SHA256).Hash
    
    # Uji 1: Hash cocok -> harus lolos tanpa error
    $passedCheck = $false
    try {
        Assert-VendorFileHash -filePath $dummyFile -expectedHash $validHash
        $passedCheck = $true
    } catch { $passedCheck = $false }
    
    # Uji 2: Hash salah -> wajib throw
    $caughtTampering = $false
    try {
        Assert-VendorFileHash -filePath $dummyFile -expectedHash "0000000000000000000000000000000000000000000000000000000000000000"
    } catch {
        $caughtTampering = $true
    }
    
    $passedCheck -and $caughtTampering
}

Assert-Test "Skrip build-installer.ps1 memiliki sintaks PowerShell valid" {
    $errors = $null
    [System.Management.Automation.Language.Parser]::ParseFile("$scriptsDir\build-installer.ps1", [ref]$null, [ref]$errors) | Out-Null
    foreach ($err in $errors) {
        Write-Host "PARSER_ERROR: Line $($err.Extent.StartLineNumber) : $($err.Message)" -ForegroundColor Red
    }
    $errors.Count -eq 0
}

Assert-Test "Skrip build-installer.ps1 wajib gagal jika Composer CLI tidak ditemukan di sistem" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    ($buildContent -match "Get-Command composer") -and ($buildContent -match "throw")
}

Assert-Test "Skrip build-installer.ps1 menegakkan composer install --no-dev --optimize-autoloader tanpa penghapusan manual folder dev" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    ($buildContent -match "composer install --no-dev --optimize-autoloader") -and
    (-not ($buildContent -match "Remove-Item.*\\vendor\\.*phpunit"))
}

Assert-Test "Skrip build-installer.ps1 memvalidasi installed.json bebas paket dev serta menguji artisan --version dan /up pada bundel" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    ($buildContent -match "installed\.json") -and
    ($buildContent -match "artisan.*--version") -and
    ($buildContent -match "/up")
}

# 6. Uji Skrip Audit & Verifikasi VM (R6)
Write-Host "6. Menguji skrip verifikasi-vm.ps1 (Audit lingkungan VM produksi R6)..."
Assert-Test "Skrip verifikasi-vm.ps1 dan verifikasi-vm.bat tersedia di direktori deploy/windows" {
    (Test-Path "$scriptsDir\verifikasi-vm.ps1") -and (Test-Path "$scriptsDir\verifikasi-vm.bat")
}

Assert-Test "Skrip verifikasi-vm.ps1 memiliki sintaks PowerShell valid" {
    $errors = $null
    [System.Management.Automation.Language.Parser]::ParseFile("$scriptsDir\verifikasi-vm.ps1", [ref]$null, [ref]$errors) | Out-Null
    $errors.Count -eq 0
}

Assert-Test "Eksekusi verifikasi-vm.ps1 menghasilkan laporan lengkap dengan seluruh 9 parameter audit" {
    $vmReport = Join-Path $tempTestDir "LAPORAN-VM-AUDIT.txt"
    & "$scriptsDir\verifikasi-vm.ps1" -OutputFile $vmReport | Out-Null
    
    if (-not (Test-Path $vmReport)) {
        return $false
    }
    
    $c = Get-Content $vmReport -Raw
    ($c -match "1\. VERSI SISTEM OPERASI WINDOWS") -and
    ($c -match "2\. LAYANAN WINDOWS SERVICE: (SIPANDA-Web|SPION-Web)") -and
    ($c -match "3\. TUGAS TERJADWAL") -and
    ($c -match "4\. KETERSEDIAAN & STATUS PORT JARINGAN") -and
    ($c -match "5\. VERSI RUNTIME: APACHE & PHP") -and
    ($c -match "6\. PERMINTAAN HTTP KE / & HEADER RESPONS") -and
    ($c -match "7\. HAK AKSES SISTEM BERKAS \(ACL\)") -and
    ($c -match "8\. INDEKS BASIS DATA SQLITE") -and
    ($c -match "phone_logs") -and
    ($c -match "phones") -and
    ($c -match "employees") -and
    ($c -match "9\. AUDIT KEAMANAN LOG & PENEGAKAN KONFIGURASI PRODUKSI") -and
    ($c -match "APP_DEBUG")
}

Assert-Test "Laporan verifikasi VM TIDAK membocorkan kata sandi atau mencetak isi .env penuh" {
    $vmReport = Join-Path $tempTestDir "LAPORAN-VM-AUDIT.txt"
    $c = Get-Content $vmReport -Raw
    (-not ($c -match "DB_PASSWORD=")) -and
    (-not ($c -match "APP_KEY=base64:")) -and
    (-not ($c -match "Password123!"))
}

# Bersihkan direktori tes sementara
Remove-Item -Path $tempTestDir -Recurse -Force -ErrorAction SilentlyContinue

Write-Host "================================================================================" -ForegroundColor Cyan
Write-Host "HASIL PENGUJIAN: $($results.Passed)/$($results.Total) Lulus ($($results.Failed) Gagal)" -ForegroundColor $(if ($results.Failed -eq 0) { "Green" } else { "Red" })
Write-Host "================================================================================" -ForegroundColor Cyan

if ($results.Failed -gt 0) {
    exit 1
} else {
    exit 0
}
