<#
.SYNOPSIS
    Fungsi Umum dan Utilitas Bersama (Common Library)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pencatatan log, pengecekan hak administrator,
    format jalur direktori, dan deteksi nilai default sistem.
#>

function Write-SipandaLog {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$Message,
        [ValidateSet("INFO", "WARN", "ERROR", "SUCCESS")]
        [string]$Level = "INFO",
        [string]$LogFile = $null
    )

    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    $formattedLog = "[$timestamp] [$Level] $Message"

    # Tentukan warna konsol
    $color = switch ($Level) {
        "INFO"    { "Cyan" }
        "WARN"    { "Yellow" }
        "ERROR"   { "Red" }
        "SUCCESS" { "Green" }
        Default   { "White" }
    }

    Write-Host $formattedLog -ForegroundColor $color

    # Tulis ke berkas log jika ditentukan
    if ($LogFile) {
        try {
            $logDir = Split-Path -Parent $LogFile
            if ($logDir -and !(Test-Path $logDir)) {
                New-Item -ItemType Directory -Path $logDir -Force | Out-Null
            }
            Add-Content -Path $LogFile -Value $formattedLog -Encoding UTF8 -ErrorAction SilentlyContinue
        } catch {
            # Abaikan kegagalan penulisan log berkas agar tidak menghentikan alur utama
        }
    }
}

function Test-IsAdmin {
    $currentPrincipal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
    return $currentPrincipal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function Assert-IsAdmin {
    if (!(Test-IsAdmin)) {
        throw "OPERASI MEMERLUKAN HAK AKSES ADMINISTRATOR!`nHarap jalankan PowerShell atau Command Prompt menggunakan 'Run as administrator'."
    }
}

function Format-ToForwardSlash {
    param ([string]$Path)
    if ([string]::IsNullOrEmpty($Path)) { return "" }
    return $Path.Replace('\', '/')
}

function Get-DefaultAppDir {
    return "C:\SIPANDA"
}

function Get-DefaultDataDir {
    return "C:\SIPANDA-Data"
}

function Get-AppUrl {
    param ([int]$Port = 80)
    if ($Port -eq 80) {
        return "http://localhost"
    }
    return "http://localhost:$Port"
}

function Assert-NoSecretsInPath {
    [CmdletBinding()]
    param (
        [Parameter(Mandatory = $true)]
        [string]$Path
    )

    if (!(Test-Path $Path)) { return }

    Write-SipandaLog -Message "Memindai potensi kebocoran rahasia atau data sensitif di: $Path..." -Level "INFO"

    $violations = @()

    # 1. Pindai berkas database SQLite terisi
    $dbFiles = Get-ChildItem -Path $Path -Recurse -Include "*.sqlite", "*.db" -File -ErrorAction SilentlyContinue
    foreach ($db in $dbFiles) {
        if ($db.Length -gt 0) {
            $violations += "Berkas database terdeteksi: $($db.FullName) ($($db.Length) bytes)"
        }
    }

    # 2. Pindai berkas .env aktif (bukan .env.example)
    $envFiles = Get-ChildItem -Path $Path -Recurse -Force -File -ErrorAction SilentlyContinue | Where-Object {
        $_.Name -eq ".env" -or ($_.Name -like ".env.*" -and $_.Name -notlike ".env.example*" -and $_.Name -notlike ".env.ci*")
    }
    foreach ($ef in $envFiles) {
        $violations += "Berkas .env terdeteksi dalam bundel distribusi: $($ef.FullName)"
    }

    # 3. Pindai kunci privat (*.pem, *.key, id_rsa)
    $keyFiles = Get-ChildItem -Path $Path -Recurse -Include "*.pem", "*.key", "id_rsa*" -File -ErrorAction SilentlyContinue
    foreach ($kf in $keyFiles) {
        if ($kf.Name -notmatch "package.json") {
            $violations += "Berkas kunci/sertifikat privat terdeteksi: $($kf.FullName)"
        }
    }

    if ($violations.Count -gt 0) {
        $errorMsg = "PEMINDAIAN KEAMANAN GAGAL: Terdeteksi berkas sensitif yang dilarang berada di paket distribusi!`n" + ($violations -join "`n")
        Write-SipandaLog -Message $errorMsg -Level "ERROR"
        throw $errorMsg
    }

    Write-SipandaLog -Message "Hasil pemindaian rahasia: BERSIH (tidak ditemukan kredensial atau database)." -Level "SUCCESS"
}

