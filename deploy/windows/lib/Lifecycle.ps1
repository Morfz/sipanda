<#
.SYNOPSIS
    Orkestrator Siklus Hidup Aplikasi SIPANDA (Pasang, Perbarui, Hapus)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyatukan seluruh modul pustaka lib ke dalam tiga alur utama:
    - Install-SipandaApp (Pemasangan baru / fresh install & upgrade)
    - Update-SipandaApp (Pembaruan in-place dengan backup & rollback)
    - Uninstall-SipandaApp (Pencopotan aman dengan retensi data)
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"
. "$libDir\Prerequisites.ps1"
. "$libDir\Environment.ps1"
. "$libDir\Database.ps1"
. "$libDir\Services.ps1"
. "$libDir\Tasks.ps1"
. "$libDir\Firewall.ps1"
. "$libDir\Shortcuts.ps1"

function Install-SipandaApp {
    [CmdletBinding()]
    param (
        [string]$AppDir = (Get-DefaultAppDir),
        [string]$DataDir = (Get-DefaultDataDir),
        [int]$Port = 0,
        [string]$InstitutionName = "Lapas Kelas II Banjarmasin",
        [string]$AdminPassword = "",
        [string]$PasswordFile = "",
        [switch]$IsUpgrade,
        [switch]$DryRun,
        [string]$LogFile = "$DataDir\logs\pasang.log"
    )

    if (-not $DryRun) {
        Assert-IsAdmin
    }

    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "         MEMULAI PROSES PEMASANGAN SIPANDA (MODE: $(if ($IsUpgrade) { 'UPGRADE' } else { 'FRESH INSTALL' }))" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Folder Aplikasi : $AppDir" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Folder Data     : $DataDir" -Level "INFO" -LogFile $LogFile

    # 1. Tentukan Port Web
    if ($Port -le 0) {
        $portFile = "$AppDir\port.txt"
        if ((Test-Path $portFile) -and $IsUpgrade) {
            $Port = [int](Get-Content $portFile -Raw).Trim()
        } else {
            $Port = Get-AvailablePort -PreferredPort 80 -FallbackPort 8080
        }
    }
    Write-SipandaLog -Message "Port Web        : $Port" -Level "INFO" -LogFile $LogFile

    # 2. Inisialisasi Direktori Data
    Initialize-DataDirectories -DataDir $DataDir

    # 3. Penanganan Mode Upgrade: hentikan Apache dulu agar WAL tersinkron sebelum backup
    $preBackup = $null
    if ($IsUpgrade) {
        Stop-ApacheService -ServiceName "SIPANDA-Web" -AppDir $AppDir -DryRun:$DryRun
        Stop-ApacheService -ServiceName "SPION-Web" -AppDir $AppDir -DryRun:$DryRun
        $preBackup = Invoke-PreUpgradeBackup -DataDir $DataDir
    }

    # 4. Konfigurasi Lingkungan
    Configure-LaravelEnv -AppDir $AppDir -DataDir $DataDir -Port $Port -InstitutionName $InstitutionName
    Ensure-PhpBinaries -AppDir $AppDir
    Ensure-ApacheBinaries -AppDir $AppDir
    Configure-ApacheHttpd -AppDir $AppDir -DataDir $DataDir -Port $Port -DryRun:$DryRun
    Configure-PhpIni -AppDir $AppDir -DataDir $DataDir -DryRun:$DryRun
    Save-InstallMetadata -AppDir $AppDir -DataDir $DataDir -Port $Port

    # 5. Eksekusi Migrasi & Database
    $migrateSuccess = Invoke-DatabaseMigration -AppDir $AppDir -DryRun:$DryRun
    if (-not $migrateSuccess) {
        if ($IsUpgrade -and $preBackup) {
            Write-SipandaLog -Message "Migrasi database gagal. Menjalankan ROLLBACK otomatis..." -Level "ERROR" -LogFile $LogFile
            Invoke-Rollback -DataDir $DataDir -BackupFile $preBackup
            Start-ApacheService -ServiceName "SIPANDA-Web" -DryRun:$DryRun
        }
        throw "Pemasangan dihentikan karena migrasi basis data gagal dieksekusi."
    }

    # 6. Seeder & Inisialisasi Admin
    Invoke-DatabaseSeed -AppDir $AppDir -DryRun:$DryRun | Out-Null

    if (-not $IsUpgrade) {
        $passToUse = $AdminPassword
        if ([string]::IsNullOrEmpty($passToUse) -and (-not [string]::IsNullOrEmpty($PasswordFile)) -and (Test-Path $PasswordFile)) {
            $passToUse = (Get-Content $PasswordFile -Raw).Trim()
        }
        if (![string]::IsNullOrEmpty($passToUse)) {
            Invoke-InitAdmin -AppDir $AppDir -Password $passToUse -InstitutionName $InstitutionName -DryRun:$DryRun
        }
    }

    # 7. Tautan Storage Publik & Optimasi Cache Laravel
    if (-not $DryRun -and !(Test-Path "$AppDir\public\storage") -and (Test-Path "$AppDir\artisan")) {
        $phpLink = if (Test-Path "$AppDir\php\php.exe") { "$AppDir\php\php.exe" } elseif (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } else { "" }
        if ($phpLink) {
            & $phpLink "$AppDir\artisan" storage:link --no-interaction 2>$null | Out-Null
        }
    }
    Invoke-CacheOptimization -AppDir $AppDir -DryRun:$DryRun

    # 8. Penegakan Hak Akses Minimum
    Set-SecurityAcls -AppDir $AppDir -DataDir $DataDir -DryRun:$DryRun

    # 9. Pemasangan Layanan Windows Service Apache
    Install-ApacheService -AppDir $AppDir -ServiceName "SIPANDA-Web" -DryRun:$DryRun

    # 10. Pendaftaran Tugas Terjadwal (Task Scheduler)
    Install-ScheduledTasks -AppDir $AppDir -DryRun:$DryRun

    # 11. Konfigurasi Windows Firewall
    Add-FirewallRule -Port $Port -DryRun:$DryRun

    # 12. Pintasan Start Menu tetap dibuat oleh Inno Setup; Desktop dibiarkan bersih
    Remove-SipandaShortcuts -DryRun:$DryRun

    Write-SipandaLog -Message "PEMASANGAN SIPANDA BERHASIL DISELESAIKAN SECARA LENGKAP!" -Level "SUCCESS" -LogFile $LogFile
    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
}

function Update-SipandaApp {
    [CmdletBinding()]
    param (
        [string]$AppDir = (Get-DefaultAppDir),
        [string]$DataDir = "",
        [switch]$FromGit,
        [switch]$DryRun,
        [string]$LogFile = ""
    )

    if (-not $DryRun) {
        Assert-IsAdmin
    }

    # Tentukan DataDir dari datadir.txt jika tidak disediakan
    if ([string]::IsNullOrEmpty($DataDir)) {
        $datadirFile = "$AppDir\datadir.txt"
        if (Test-Path $datadirFile) {
            $DataDir = (Get-Content $datadirFile -Raw).Trim()
        }
        if ([string]::IsNullOrEmpty($DataDir)) {
            $DataDir = Get-DefaultDataDir
        }
    }

    if ([string]::IsNullOrEmpty($LogFile)) {
        $LogFile = "$DataDir\logs\perbarui.log"
    }

    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "            MEMULAI PROSES PEMBARUAN SIPANDA (IN-PLACE UPGRADE)                 " -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Direktori Aplikasi : $AppDir" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Direktori Data     : $DataDir" -Level "INFO" -LogFile $LogFile

    # 1. Hentikan Layanan Web lebih dulu agar berkas SQLite WAL bersih saat pencadangan
    Stop-ApacheService -ServiceName "SIPANDA-Web" -AppDir $AppDir -DryRun:$DryRun
    Stop-ApacheService -ServiceName "SPION-Web" -AppDir $AppDir -DryRun:$DryRun

    # 2. Buat Cadangan Pra-Pembaruan
    $preBackup = Invoke-PreUpgradeBackup -DataDir $DataDir
    if (-not $preBackup) {
        Write-SipandaLog -Message "Peringatan: Berkas database belum ada atau kosong, melanjutkan tanpa cadangan." -Level "WARN" -LogFile $LogFile
    }

    # 3. Pembaruan Berkas Program
    $isGitRepo = (Test-Path "$AppDir\.git") -or $FromGit
    if ($isGitRepo) {
        Write-SipandaLog -Message "Terdeteksi repositori Git. Menjalankan 'git fetch' & 'git reset --hard'..." -Level "INFO" -LogFile $LogFile
        if (-not $DryRun) {
            Push-Location $AppDir
            try {
                & git fetch --depth 1 origin release
                if ($LASTEXITCODE -ne 0) {
                    throw "Gagal menjalankan 'git fetch --depth 1 origin release'."
                }
                & git reset --hard origin/release
                if ($LASTEXITCODE -ne 0) {
                    throw "Gagal menjalankan 'git reset --hard origin/release'."
                }
            } finally {
                Pop-Location
            }
        }
        Write-SipandaLog -Message "Pembaruan berkas dari branch release berhasil disinkronkan." -Level "SUCCESS" -LogFile $LogFile
    } else {
        Write-SipandaLog -Message "Instalasi berbasis ZIP: Berkas program telah diperbarui di tempat." -Level "INFO" -LogFile $LogFile
    }

    # 4. Baca Port
    $port = 80
    $portFile = "$AppDir\port.txt"
    if (Test-Path $portFile) {
        $port = [int](Get-Content $portFile -Raw).Trim()
    }

    # 5. Konfigurasi Apache & PHP (jika ada template baru)
    Configure-ApacheHttpd -AppDir $AppDir -DataDir $DataDir -Port $port -DryRun:$DryRun
    Configure-PhpIni -AppDir $AppDir -DataDir $DataDir -DryRun:$DryRun

    # 6. Eksekusi Migrasi Skema Database dengan Proteksi Rollback
    $migrateSuccess = Invoke-DatabaseMigration -AppDir $AppDir -DryRun:$DryRun
    if (-not $migrateSuccess) {
        Write-SipandaLog -Message "Migrasi skema database gagal! Melakukan ROLLBACK otomatis..." -Level "ERROR" -LogFile $LogFile
        if ($preBackup) {
            Invoke-Rollback -DataDir $DataDir -BackupFile $preBackup
        }
        Start-ApacheService -ServiceName "SIPANDA-Web" -DryRun:$DryRun
        throw "Pembaruan GAGAL pada tahap migrasi database. Basis data telah dikembalikan ke kondisi cadangan."
    }

    # 7. Tautan Storage Publik, Seeder Produksi & Optimasi Cache
    if (-not $DryRun -and !(Test-Path "$AppDir\public\storage") -and (Test-Path "$AppDir\artisan")) {
        $phpLink = if (Test-Path "$AppDir\php\php.exe") { "$AppDir\php\php.exe" } elseif (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } else { "" }
        if ($phpLink) {
            & $phpLink "$AppDir\artisan" storage:link --no-interaction 2>$null | Out-Null
        }
    }
    Invoke-DatabaseSeed -AppDir $AppDir -DryRun:$DryRun | Out-Null
    Invoke-CacheOptimization -AppDir $AppDir -DryRun:$DryRun

    # 8. Nyalakan Kembali Layanan
    Start-ApacheService -ServiceName "SIPANDA-Web" -DryRun:$DryRun

    Write-SipandaLog -Message "PROSES PEMBARUAN SIPANDA BERHASIL SELESAI!" -Level "SUCCESS" -LogFile $LogFile
    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
}

function Uninstall-SipandaApp {
    [CmdletBinding()]
    param (
        [string]$AppDir = (Get-DefaultAppDir),
        [string]$DataDir = (Get-DefaultDataDir),
        [bool]$KeepData = $true,
        [switch]$DryRun,
        [string]$LogFile = "$DataDir\logs\hapus.log"
    )

    if (-not $DryRun) {
        Assert-IsAdmin
    }

    if (-not $KeepData -and $LogFile -and $LogFile.StartsWith($DataDir, [System.StringComparison]::OrdinalIgnoreCase)) {
        $LogFile = "$env:TEMP\sipanda-hapus.log"
    }

    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "                   MEMULAI PROSES PENGHAPUSAN SIPANDA                           " -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Folder Aplikasi : $AppDir" -Level "INFO" -LogFile $LogFile
    Write-SipandaLog -Message "Folder Data     : $DataDir (Pertahankan Data: $KeepData)" -Level "INFO" -LogFile $LogFile

    # 1. Hentikan seluruh proses aktif dan Cabut Layanan Windows Service
    if (-not $DryRun) {
        try {
            Stop-Process -Name "SIPANDA-Panel", "httpd", "php", "cloudflared" -Force -ErrorAction SilentlyContinue
            Get-CimInstance Win32_Process -Filter "Name='node.exe'" -ErrorAction SilentlyContinue |
                Where-Object { $_.CommandLine -match 'services[/\\]whatsapp' } |
                ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
        } catch { }
    }
    Uninstall-ApacheService -AppDir $AppDir -ServiceName "SIPANDA-Web" -DryRun:$DryRun

    # 2. Hapus Tugas Terjadwal
    Uninstall-ScheduledTasks -DryRun:$DryRun

    # 3. Hapus Aturan Firewall
    $port = 80
    $portFile = "$AppDir\port.txt"
    if (Test-Path $portFile) {
        $port = [int](Get-Content $portFile -Raw).Trim()
    }
    Remove-FirewallRule -Port $port -DryRun:$DryRun

    # 4. Hapus Pintasan Desktop
    Remove-SipandaShortcuts -DryRun:$DryRun

    # 5. Penanganan Data Operasional (Data-Safe)
    if ($KeepData) {
        Write-SipandaLog -Message "DATA AMAN: Folder data di '$DataDir' dipertahankan untuk riwayat/pemasangan ulang." -Level "SUCCESS" -LogFile $LogFile
    } else {
        Write-SipandaLog -Message "PERINGATAN: Menghapus folder data '$DataDir' secara permanen..." -Level "WARN" -LogFile $LogFile
        if (-not $DryRun -and (Test-Path $DataDir)) {
            Start-Sleep -Milliseconds 1200
            Remove-Item -Path $DataDir -Recurse -Force -ErrorAction SilentlyContinue
            if (Test-Path $DataDir) {
                Start-Sleep -Milliseconds 1000
                Remove-Item -Path $DataDir -Recurse -Force -ErrorAction SilentlyContinue
            }
        }
        Write-SipandaLog -Message "Folder data '$DataDir' telah dihapus." -Level "SUCCESS" -LogFile $LogFile
    }

    Write-SipandaLog -Message "PENGHAPUSAN SIPANDA SELESAI!" -Level "SUCCESS" -LogFile $LogFile
    Write-SipandaLog -Message "================================================================================" -Level "INFO" -LogFile $LogFile
}

