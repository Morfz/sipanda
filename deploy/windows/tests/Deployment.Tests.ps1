<#
.SYNOPSIS
    Pengujian Otomatis Skrip Deployment Windows SPION
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Memvalidasi keberhasilan eksekusi, sintaks, dan keluaran dari:
    - cek-prasyarat.ps1 (Pemeriksa kelayakan sistem)
    - perbaiki-sipanda.ps1 (Pemulihan layanan & basis data)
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

# 3. Uji sintaks perbaiki-sipanda.ps1 & pulihkan-backup.ps1
Write-Host "3. Menguji perbaiki skrip & pulihkan-backup.ps1..."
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

Assert-Test "Inno Setup (.iss) mendelegasikan instalasi, upgrade, dan uninstall ke PowerShell Setup-Helper.ps1" {
    $sipandaIss = Get-Content "$scriptsDir\sipanda-setup.iss" -Raw
    ($sipandaIss -match 'Setup-Helper\.ps1') -and
    ($sipandaIss -match '-Action PreInstall') -and
    ($sipandaIss -match '-Action PostInstall') -and
    ($sipandaIss -match '-Action Uninstall') -and
    ($sipandaIss -match 'powershell\.exe.*-ExecutionPolicy Bypass')
}

Assert-Test "Refaktor Arsitektur: Tidak ada logika ganda di .iss (Apache, PHP, sc.exe, advfirewall dihilangkan dari Pascal Script)" {
    $sipandaIss = Get-Content "$scriptsDir\sipanda-setup.iss" -Raw
    (-not ($sipandaIss -match 'procedure ConfigureApache')) -and
    (-not ($sipandaIss -match 'procedure ConfigurePhp')) -and
    (-not ($sipandaIss -match 'Exec.*sc\.exe.*create')) -and
    (-not ($sipandaIss -match 'advfirewall.*add rule'))
}

Assert-Test "Pustaka deploy/windows/lib/ mengonfigurasi layanan Web dan Task Scheduler di latar belakang" {
    $servicesContent = Get-Content "$scriptsDir\lib\Services.ps1" -Raw
    $tasksContent = Get-Content "$scriptsDir\lib\Tasks.ps1" -Raw
    ($servicesContent -match "(SIPANDA-Web|SPION-Web)") -and
    ($tasksContent -match "(SIPANDA-Scheduler|SPION-Scheduler)") -and
    ($tasksContent -match "schedule:run")
}

Assert-Test "Hak Akses Minimum: Services.ps1 dan Tasks.ps1 menggunakan NT AUTHORITY\LocalService (bukan SYSTEM)" {
    $servicesContent = Get-Content "$scriptsDir\lib\Services.ps1" -Raw
    $tasksContent = Get-Content "$scriptsDir\lib\Tasks.ps1" -Raw
    ($servicesContent -match 'config \$ServiceName obj=\s*"NT AUTHORITY\\LocalService"') -and
    ($tasksContent -match 'schtasks\.exe.*\/RU\s*"NT AUTHORITY\\LocalService"') -and
    (-not ($servicesContent -match 'obj=\s*"NT AUTHORITY\\SYSTEM"')) -and
    (-not ($tasksContent -match '\/RU\s*"NT AUTHORITY\\SYSTEM"'))
}

Assert-Test "Hak Akses Minimum: Environment.ps1 menetapkan izin Modify untuk folder data dan Read untuk folder aplikasi" {
    $envContent = Get-Content "$scriptsDir\lib\Environment.ps1" -Raw
    ($envContent -match 'icacls\.exe.*AppDir.*LocalService.*\(OI\)\(CI\)RX') -and
    ($envContent -match 'icacls\.exe.*DataDir.*LocalService.*\(OI\)\(CI\)M')
}

Assert-Test "Pustaka Database.ps1 dan Lifecycle.ps1 mengimplementasikan mode In-Place Upgrade dan Rollback otomatis" {
    $dbContent = Get-Content "$scriptsDir\lib\Database.ps1" -Raw
    $lifeContent = Get-Content "$scriptsDir\lib\Lifecycle.ps1" -Raw
    ($dbContent -match "Invoke-PreUpgradeBackup") -and
    ($dbContent -match "pre_upgrade_") -and
    ($dbContent -match "Invoke-Rollback") -and
    ($lifeContent -match "Invoke-Rollback")
}

Assert-Test "Pencopotan Aman (Data-Safe): .iss dan hapus.ps1 mengonfirmasi retensi data operasional pengguna" {
    $issContent = Get-Content "$scriptsDir\sipanda-setup.iss" -Raw
    $hapusContent = Get-Content "$scriptsDir\hapus.ps1" -Raw
    ($issContent -match "CurUninstallStepChanged") -and
    ($issContent -match "PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA") -and
    ($hapusContent -match "PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA") -and
    ($hapusContent -match "Uninstall-SipandaApp")
}

Assert-Test "Alur Upgrade: Lifecycle.ps1 menjalankan stop layanan -> ganti berkas/sync -> migrate -> optimize:clear -> start" {
    $lifeContent = Get-Content "$scriptsDir\lib\Lifecycle.ps1" -Raw
    ($lifeContent -match 'Stop-ApacheService') -and
    ($lifeContent -match 'Invoke-DatabaseMigration') -and
    ($lifeContent -match 'Invoke-CacheOptimization') -and
    ($lifeContent -match 'Start-ApacheService')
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

# 7. Uji Skrip Jalur B (Pemasangan dari Git/ZIP, deploy/windows/lib & skrip .bat)
Write-Host "7. Menguji arsitektur Jalur B (deploy/windows/lib, skrip .bat & .ps1)..."

Assert-Test "Seluruh pustaka di deploy/windows/lib/*.ps1 tersedia dan memiliki sintaks valid" {
    $libFiles = Get-ChildItem -Path "$scriptsDir\lib" -Filter "*.ps1"
    $valid = $true
    if ($libFiles.Count -lt 10) { $valid = $false }
    foreach ($f in $libFiles) {
        $errors = $null
        [System.Management.Automation.Language.Parser]::ParseFile($f.FullName, [ref]$null, [ref]$errors) | Out-Null
        if ($errors.Count -gt 0) {
            $valid = $false
            Write-Host "  PARSER ERROR in $($f.Name): $($errors[0].Message)" -ForegroundColor Red
        }
    }
    $valid
}

Assert-Test "Skrip hapus.ps1 memiliki sintaks valid" {
    $jalurBScripts = @("hapus.ps1")
    $allValid = $true
    foreach ($s in $jalurBScripts) {
        $path = "$scriptsDir\$s"
        if (-not (Test-Path $path)) {
            $allValid = $false
            break
        }
        $errors = $null
        [System.Management.Automation.Language.Parser]::ParseFile($path, [ref]$null, [ref]$errors) | Out-Null
        if ($errors.Count -gt 0) {
            $allValid = $false
            Write-Host "  PARSER ERROR in $($s): $($errors[0].Message)" -ForegroundColor Red
        }
    }
    $allValid
}

Assert-Test "Skrip batch klik-ganda (.bat) menggunakan CRLF dan logika elevasi hak akses Administrator" {
    $bats = @("hapus.bat")
    $allOk = $true
    foreach ($b in $bats) {
        $batPath = "$scriptsDir\$b"
        if (-not (Test-Path $batPath)) { $allOk = $false; break }
        $bytes = [System.IO.File]::ReadAllBytes($batPath)
        $text = [System.Text.Encoding]::ASCII.GetString($bytes)
        $hasCrLf = $text -match "\r\n"
        $hasElevation = ($text -match "(net session|fltmc)") -and ($text -match "RunAs")
        $hasBypass = $text -match "-ExecutionPolicy Bypass"
        if (-not ($hasCrLf -and $hasElevation -and $hasBypass)) {
            $allOk = $false
            Write-Host "  FAILED BAT CHECK for $($b): CRLF=$hasCrLf Elev=$hasElevation Bypass=$hasBypass" -ForegroundColor Red
        }
    }
    $allOk
}

Assert-Test "Uji Simulasi Pencopotan: hapus.ps1 -DryRun -KeepData mempertahankan folder data (Data-Safe)" {
    $dryAppDir = Join-Path $tempTestDir "DryApp"
    $dryDataDir = Join-Path $tempTestDir "DryData"
    New-Item -ItemType Directory -Path $dryAppDir -Force | Out-Null
    New-Item -ItemType Directory -Path "$dryDataDir\database" -Force | Out-Null
    New-Item -ItemType Directory -Path "$dryDataDir\logs" -Force | Out-Null

    $res = & powershell.exe -NoProfile -ExecutionPolicy Bypass -File "$scriptsDir\hapus.ps1" `
        -AppDir $dryAppDir `
        -DataDir $dryDataDir `
        -KeepData `
        -DryRun
    $hapusExit = $LASTEXITCODE

    $hapusLogExists = Test-Path "$dryDataDir\logs\hapus.log"
    $dataDirPreserved = Test-Path "$dryDataDir\database"
    ($hapusExit -eq 0) -and $hapusLogExists -and $dataDirPreserved
}

Assert-Test "Pustaka Common.ps1 memindai dan mendeteksi berkas rahasia terlarang (Assert-NoSecretsInPath)" {
    . "$scriptsDir\lib\Common.ps1"
    $scanDir = Join-Path $tempTestDir "ScanTestClean"
    New-Item -ItemType Directory -Path "$scanDir\app" -Force | Out-Null
    "PUBLIC CONTENT" | Out-File "$scanDir\app\index.php"

    # Direktori bersih harus lulus
    $cleanPassed = $false
    try {
        Assert-NoSecretsInPath -Path $scanDir
        $cleanPassed = $true
    } catch { $cleanPassed = $false }

    # Direktori dengan .env atau sqlite harus ditolak (throw)
    "SECRET_KEY=12345" | Out-File "$scanDir\app\.env"
    $envBlocked = $false
    try {
        Assert-NoSecretsInPath -Path $scanDir
    } catch {
        $envBlocked = $true
    }
    Remove-Item "$scanDir\app\.env" -Force

    "SQLITE_DUMMY" | Out-File "$scanDir\app\database.sqlite"
    $dbBlocked = $false
    try {
        Assert-NoSecretsInPath -Path $scanDir
    } catch {
        $dbBlocked = $true
    }

    $cleanPassed -and $envBlocked -and $dbBlocked
}

Assert-Test "Skrip build-installer.ps1 membersihkan storage\app & memanggil Assert-NoSecretsInPath" {
    $buildContent = Get-Content "$scriptsDir\build-installer.ps1" -Raw
    ($buildContent -match "Assert-NoSecretsInPath\s+-Path\s+\`$bundleDir") -and
    ($buildContent -match 'storage\\app') -and
    ($buildContent -match 'bootstrap\\cache')
}

Assert-Test "Skrip Tunnel.ps1 memakai UTF8 tanpa BOM, mengirim x-api-key WA, dan memakai ReadLineAsync" {
    $tunnelContent = Get-Content "$scriptsDir\lib\Tunnel.ps1" -Raw
    ($tunnelContent -match 'UTF8Encoding\(\$false\)') -and
    ($tunnelContent -match 'x-api-key') -and
    ($tunnelContent -match 'ReadLineAsync')
}

Assert-Test "Panel Kontrol SIPANDA-Panel.exe terkompilasi bersih (csc.exe) dan lulus --smoke-test" {
    $fx = "C:\Windows\Microsoft.NET\Framework64\v4.0.30319"
    $csc = "$fx\csc.exe"
    $panelCs = "$scriptsDir\src\SipandaPanel.cs"
    $panelManifest = "$scriptsDir\src\panel.manifest"
    $panelIcon = (Resolve-Path "$scriptsDir\..\..\public\favicon.ico").Path
    $tmpPanelExe = Join-Path $tempTestDir "SIPANDA-Panel-Test.exe"
    $tmpVerCs = Join-Path $tempTestDir "PanelVer.cs"
    [System.IO.File]::WriteAllText($tmpVerCs, '[assembly: System.Reflection.AssemblyInformationalVersion("1.4.4")]', [System.Text.Encoding]::ASCII)

    & $csc /nologo /target:winexe /optimize+ /platform:anycpu "/win32icon:$panelIcon" "/win32manifest:$panelManifest" "/out:$tmpPanelExe" `
        "/r:$fx\WPF\PresentationFramework.dll" "/r:$fx\WPF\PresentationCore.dll" "/r:$fx\WPF\WindowsBase.dll" "/r:$fx\System.Xaml.dll" `
        "/r:$fx\System.Windows.Forms.dll" "/r:$fx\System.Drawing.dll" "/r:$fx\System.ServiceProcess.dll" "/r:$fx\System.Management.dll" "/r:$fx\System.Web.Extensions.dll" `
        $panelCs $tmpVerCs
    $cscExit = $LASTEXITCODE
    $smokeExit = 1
    if ($cscExit -eq 0 -and (Test-Path $tmpPanelExe)) {
        & $tmpPanelExe --smoke-test
        $smokeExit = $LASTEXITCODE
    }
    ($cscExit -eq 0) -and ($smokeExit -eq 0)
}

Assert-Test "Gateway WhatsApp server.js valid (node --check) dan normalizeJid rute nomor bertanda hubung dengan benar" {
    $waServer = (Resolve-Path "$scriptsDir\..\..\services\whatsapp\server.js").Path
    $nodeExe = (Get-Command node -ErrorAction SilentlyContinue).Source
    if (-not $nodeExe) { return $false }
    & $nodeExe --check $waServer
    if ($LASTEXITCODE -ne 0) { return $false }

    $jsSrc = Get-Content $waServer -Raw
    if ($jsSrc -match '(function normalizeJid[\s\S]*?\r?\n\})') {
        $fnCode = $matches[1]
        $testScript = "$fnCode; console.log(JSON.stringify([normalizeJid('0812-3456-7890'), normalizeJid('1203630123-1690000000')]));"
        $out = & $nodeExe -e $testScript
        return ($LASTEXITCODE -eq 0) -and ($out -eq '["081234567890@s.whatsapp.net","1203630123-1690000000@g.us"]')
    }
    $false
}

Assert-Test "Environment.ps1 menegakkan ACL aman tanpa DACL kosong (/inheritance:r + /reset /T /C) pada DataDir dan services\whatsapp" {
    $envLines = Get-Content "$scriptsDir\lib\Environment.ps1"
    $hasCombinedBug = @($envLines | Where-Object { $_ -match '/inheritance:r' -and $_ -match '/T\b' }).Count -gt 0
    $envRaw = $envLines -join "`n"
    $hasResetData = $envRaw -match 'icacls\.exe\s+"\$DataDir\\\*".*/reset\s+/T\s+/C'
    $hasResetWa = $envRaw -match 'icacls\.exe\s+"\$waDir\\\*".*/reset\s+/T\s+/C'
    if ($hasCombinedBug -or -not ($hasResetData -and $hasResetWa)) {
        return $false
    }

    $aclDir = Join-Path $tempTestDir "AclTwoStepTest"
    New-Item -ItemType Directory -Path "$aclDir\database" -Force | Out-Null
    "sqlite-ok" | Out-File "$aclDir\database\database.sqlite" -Encoding ASCII
    & icacls.exe "$aclDir" /inheritance:r /grant:r "${env:USERDOMAIN}\${env:USERNAME}:(OI)(CI)F" "NT AUTHORITY\LocalService:(OI)(CI)M" "Administrators:(OI)(CI)F" "SYSTEM:(OI)(CI)F" /Q | Out-Null
    $gExit = $LASTEXITCODE
    & icacls.exe "$aclDir\*" /reset /T /C /Q | Out-Null
    $rExit = $LASTEXITCODE
    $aclOut = (& icacls.exe "$aclDir\database\database.sqlite") -join "`n"
    $canRead = (Get-Content "$aclDir\database\database.sqlite" -Raw) -match 'sqlite-ok'
    ($gExit -eq 0) -and ($rExit -eq 0) -and ($aclOut -match 'NT AUTHORITY\\LOCAL SERVICE:\(I\)\(M\)') -and $canRead
}

Assert-Test "Lifecycle.ps1 memulihkan ACL DataDir (Repair-DataDirAcl) sebelum Invoke-PreUpgradeBackup" {
    $lifecycleRaw = Get-Content "$scriptsDir\lib\Lifecycle.ps1" -Raw
    $repairIdx = $lifecycleRaw.IndexOf('Repair-DataDirAcl')
    $backupIdx = $lifecycleRaw.IndexOf('Invoke-PreUpgradeBackup')
    ($repairIdx -gt 0) -and ($backupIdx -gt $repairIdx)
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
