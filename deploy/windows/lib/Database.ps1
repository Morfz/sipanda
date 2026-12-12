<#
.SYNOPSIS
    Manajemen Basis Data SQLite, Migrasi, Cadangan, dan Rollback
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi inisialisasi folder data, cadangan pra-pembaruan,
    eksekusi migrasi skema database, inisialisasi akun admin awal, serta rollback otomatis.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Initialize-DataDirectories {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$DataDir
    )

    $folders = @(
        "$DataDir\database",
        "$DataDir\logs",
        "$DataDir\backups",
        "$DataDir\storage\app\private",
        "$DataDir\storage\framework\cache",
        "$DataDir\storage\framework\sessions",
        "$DataDir\storage\framework\views"
    )

    foreach ($f in $folders) {
        if (!(Test-Path $f)) {
            New-Item -ItemType Directory -Path $f -Force | Out-Null
        }
    }

    $dbFile = "$DataDir\database\database.sqlite"
    if (!(Test-Path $dbFile)) {
        New-Item -ItemType File -Path $dbFile -Force | Out-Null
        Write-SipandaLog -Message "Berkas database SQLite baru diinisialisasi: $dbFile" -Level "SUCCESS"
    }
}

function Invoke-PreUpgradeBackup {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$DataDir
    )

    $dbFile = "$DataDir\database\database.sqlite"
    if ((Test-Path $dbFile) -and ((Get-Item $dbFile).Length -gt 0)) {
        $backupDir = "$DataDir\backups"
        if (!(Test-Path $backupDir)) {
            New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
        }

        $dateStr = Get-Date -Format "yyyyMMdd_HHmmss"
        $backupFile = "$backupDir\pre_upgrade_$dateStr.sqlite"

        Copy-Item -Path $dbFile -Destination $backupFile -Force
        Write-SipandaLog -Message "Cadangan basis data pra-pembaruan berhasil dibuat: $backupFile" -Level "SUCCESS"
        return $backupFile
    }

    return $null
}

function Invoke-DatabaseMigration {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [string]$PhpExe = "$AppDir\php\php.exe",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Melewati eksekusi migrasi database riil." -Level "INFO"
        return $true
    }

    if (!(Test-Path $PhpExe)) {
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd) { $PhpExe = $phpCmd.Source }
        else { throw "PHP CLI tidak ditemukan di '$PhpExe'." }
    }

    # Pastikan direktori vendor/autoload.php tersedia sebelum menjalankan artisan
    $autoloadPhp = "$AppDir\vendor\autoload.php"
    if (!(Test-Path $autoloadPhp)) {
        Write-SipandaLog -Message "Berkas vendor\autoload.php belum ditemukan. Menyiapkan dependensi PHP..." -Level "WARNING"
        $composerBat = "$AppDir\php\composer.bat"
        $composerPhar = "$AppDir\php\composer.phar"
        
        if (Test-Path $composerBat) {
            Write-SipandaLog -Message "Menjalankan composer install via php\composer.bat..." -Level "INFO"
            & $composerBat install --no-dev --optimize-autoloader 2>&1 | Out-Null
        } elseif (Test-Path $composerPhar) {
            Write-SipandaLog -Message "Menjalankan composer install via php\composer.phar..." -Level "INFO"
            & $PhpExe $composerPhar install --no-dev --optimize-autoloader 2>&1 | Out-Null
        } else {
            $compCmd = Get-Command composer -ErrorAction SilentlyContinue
            if ($compCmd) {
                Write-SipandaLog -Message "Menjalankan composer install via Composer sistem..." -Level "INFO"
                & composer install --no-dev --optimize-autoloader 2>&1 | Out-Null
            } else {
                throw "Pustaka 'vendor' belum ada dan Composer tidak ditemukan. Pastikan folder 'vendor' disertakan dalam paket instalasi."
            }
        }
    }

    Write-SipandaLog -Message "Menjalankan migrasi skema basis data (artisan migrate --force)..." -Level "INFO"
    $artisan = "$AppDir\artisan"

    $output = & $PhpExe $artisan migrate --force 2>&1
    $exitCode = $LASTEXITCODE

    if ($exitCode -eq 0) {
        Write-SipandaLog -Message "Migrasi skema database berhasil diselesaikan." -Level "SUCCESS"
        return $true
    } else {
        Write-SipandaLog -Message "Migrasi skema database GAGAL (Exit Code: $exitCode)! Output: $output" -Level "ERROR"
        return $false
    }
}

function Invoke-DatabaseSeed {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [string]$PhpExe = "$AppDir\php\php.exe",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Melewati eksekusi seeder produksi." -Level "INFO"
        return $true
    }

    if (!(Test-Path $PhpExe)) {
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd) { $PhpExe = $phpCmd.Source }
        else { throw "PHP CLI tidak ditemukan di '$PhpExe'." }
    }

    Write-SipandaLog -Message "Menjalankan seeder data produksi (ProductionSeeder)..." -Level "INFO"
    $artisan = "$AppDir\artisan"

    $output = & $PhpExe $artisan db:seed --class="Database\Seeders\ProductionSeeder" --force 2>&1
    if ($LASTEXITCODE -eq 0) {
        Write-SipandaLog -Message "Seeder produksi berhasil dieksekusi." -Level "SUCCESS"
        return $true
    } else {
        Write-SipandaLog -Message "Seeder produksi mengalami kendala: $output" -Level "WARN"
        return $false
    }
}

function Invoke-InitAdmin {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [Parameter(Mandatory = $true)]
        [string]$Password,
        [string]$InstitutionName = "Lapas Kelas II Banjarmasin",
        [string]$PhpExe = "$AppDir\php\php.exe",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Melewati pembuatan akun Admin." -Level "INFO"
        return $true
    }

    if (!(Test-Path $PhpExe)) {
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd) { $PhpExe = $phpCmd.Source }
        else { throw "PHP CLI tidak ditemukan di '$PhpExe'." }
    }

    $artisan = "$AppDir\artisan"

    # Pastikan APP_KEY sudah dibuat (jangan timpa APP_KEY yang sudah dibuat oleh Environment.ps1)
    $envPath = "$AppDir\.env"
    $hasAppKey = (Test-Path $envPath) -and ((Get-Content $envPath -Raw -ErrorAction SilentlyContinue) -match '(?m)^APP_KEY=base64:.+')
    if (-not $hasAppKey) {
        & $PhpExe $artisan key:generate --force | Out-Null
    }

    # Tulis password ke berkas sementara yang diamankan dengan ACL (UTF-8 tanpa BOM)
    $tmpPassFile = Join-Path $env:TEMP "sipanda_init_pass_$(Get-Random).tmp"
    $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($tmpPassFile, $Password, $utf8NoBom)

    try {
        & icacls.exe "$tmpPassFile" /inheritance:r /grant:r "*S-1-5-32-544:(F)" "*S-1-5-18:(F)" | Out-Null

        Write-SipandaLog -Message "Menginisialisasi akun Admin SIPANDA..." -Level "INFO"
        $output = & $PhpExe $artisan sipanda:init-admin --password-file="$tmpPassFile" --institution="$InstitutionName" 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-SipandaLog -Message "Inisialisasi akun Admin berhasil diselesaikan." -Level "SUCCESS"
            return $true
        } else {
            Write-SipandaLog -Message "Inisialisasi Admin gagal: $output" -Level "ERROR"
            return $false
        }
    } finally {
        if (Test-Path $tmpPassFile) {
            Remove-Item -Path $tmpPassFile -Force -ErrorAction SilentlyContinue
        }
    }
}

function Invoke-Rollback {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$DataDir,
        [Parameter(Mandatory = $true)]
        [string]$BackupFile
    )

    $dbFile = "$DataDir\database\database.sqlite"
    if (Test-Path $BackupFile) {
        Write-SipandaLog -Message "Melakukan ROLLBACK basis data dari cadangan: $BackupFile..." -Level "WARN"
        Remove-Item -Path "$dbFile-wal", "$dbFile-shm" -Force -ErrorAction SilentlyContinue
        Copy-Item -Path $BackupFile -Destination $dbFile -Force
        Write-SipandaLog -Message "Basis data berhasil dipulihkan ke kondisi pra-pembaruan." -Level "SUCCESS"
    } else {
        Write-SipandaLog -Message "Berkas cadangan untuk rollback tidak ditemukan di: $BackupFile" -Level "ERROR"
    }
}

function Invoke-CacheOptimization {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$AppDir,
        [string]$PhpExe = "$AppDir\php\php.exe",
        [switch]$DryRun
    )

    if ($DryRun) {
        Write-SipandaLog -Message "[DRY-RUN] Melewati optimasi cache Laravel." -Level "INFO"
        return
    }

    if (!(Test-Path $PhpExe)) {
        $phpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($phpCmd) { $PhpExe = $phpCmd.Source }
        else { return }
    }

    $artisan = "$AppDir\artisan"

    Write-SipandaLog -Message "Membersihkan dan membangun ulang cache performa produksi..." -Level "INFO"
    & $PhpExe $artisan optimize:clear | Out-Null
    & $PhpExe $artisan config:cache | Out-Null
    & $PhpExe $artisan route:cache | Out-Null
    & $PhpExe $artisan view:cache | Out-Null
    Write-SipandaLog -Message "Cache rute, konfigurasi, dan tampilan produksi berhasil dioptimasi." -Level "SUCCESS"
}

