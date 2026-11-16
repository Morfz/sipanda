<#
.SYNOPSIS
    Pemeriksaan Prasyarat Sistem & Jaringan
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pendeteksi IP LAN, pengecekan ketersediaan port,
    arsitektur sistem 64-bit, RAM, ruang disk, dan runtime VC++ 2015-2022.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

function Get-LanIpAddress {
    $ip = "127.0.0.1"
    try {
        $adapters = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction Stop | 
            Where-Object { 
                $_.InterfaceAlias -notmatch 'Loopback|vEthernet|Virtual|VMware|VirtualBox|WSL' -and 
                $_.IPAddress -notlike '169.254*' -and 
                $_.IPAddress -notlike '127.*'
            }
        if ($adapters) {
            $primary = $adapters | Select-Object -First 1
            $ip = $primary.IPAddress
        }
    } catch {
        # Fallback via WMI / CIM
        try {
            $wmi = Get-CimInstance Win32_NetworkAdapterConfiguration -Filter "IPEnabled = True" | Select-Object -First 1
            if ($wmi -and $wmi.IPAddress) {
                $ip = $wmi.IPAddress[0]
            }
        } catch {
            $ip = "127.0.0.1"
        }
    }
    return $ip
}

function Test-PortInUse {
    param ([int]$Port)
    try {
        $conn = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
        return ($null -ne $conn)
    } catch {
        # Fallback menggunakan netstat
        $output = netstat -ano | Select-String ":$Port\s+.*LISTENING"
        return ($output.Count -gt 0)
    }
}

function Get-AvailablePort {
    param (
        [int]$PreferredPort = 80,
        [int]$FallbackPort = 8080
    )

    if (-not (Test-PortInUse -Port $PreferredPort)) {
        return $PreferredPort
    }
    return $FallbackPort
}

function Test-VcRedistInstalled {
    $keys = @(
        "HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64",
        "HKLM:\SOFTWARE\WOW6432Node\Microsoft\VisualStudio\14.0\VC\Runtimes\x64"
    )
    foreach ($k in $keys) {
        if (Test-Path $k) {
            $installed = (Get-ItemProperty -Path $k -Name "Installed" -ErrorAction SilentlyContinue).Installed
            if ($installed -eq 1) { return $true }
        }
    }

    # Cek via registri uninstall
    $uninstPaths = @(
        "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\*",
        "HKLM:\SOFTWARE\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall\*"
    )
    $found = Get-ItemProperty -Path $uninstPaths -ErrorAction SilentlyContinue |
        Where-Object { $_.DisplayName -like "*Visual C++ 2015*x64*" -or $_.DisplayName -like "*Visual C++ 2017*x64*" -or $_.DisplayName -like "*Visual C++ 2019*x64*" -or $_.DisplayName -like "*Visual C++ 2022*x64*" }

    return ($null -ne $found)
}

function Test-SystemPrerequisites {
    param (
        [int]$TargetPort = 80,
        [string]$TargetDrive = "C:"
    )

    $report = [PSCustomObject]@{
        Is64Bit           = [System.Environment]::Is64BitOperatingSystem
        WindowsBuild      = [System.Environment]::OSVersion.Version.Build
        WindowsVersion    = [System.Environment]::OSVersion.VersionString
        RamGB             = [math]::Round((Get-CimInstance Win32_PhysicalMemory | Measure-Object -Property Capacity -Sum).Sum / 1GB, 2)
        DiskFreeGB        = 0
        PortAvailable     = (-not (Test-PortInUse -Port $TargetPort))
        TargetPort        = $TargetPort
        VcRedistInstalled = (Test-VcRedistInstalled)
        LanIP             = (Get-LanIpAddress)
        IsEligible        = $true
        Warnings          = @()
        Errors            = @()
    }

    # Cek Disk Free Space
    try {
        $driveLetter = $TargetDrive.Substring(0, 1)
        $disk = Get-CimInstance Win32_LogicalDisk -Filter "DeviceID = '$driveLetter`:'" -ErrorAction SilentlyContinue
        if ($disk) {
            $report.DiskFreeGB = [math]::Round($disk.FreeSpace / 1GB, 2)
        }
    } catch {}

    # Validasi Arsitektur
    if (-not $report.Is64Bit) {
        $report.IsEligible = $false
        $report.Errors += "SIPANDA mewajibkan sistem operasi Windows 64-bit."
    }

    # Validasi RAM
    if ($report.RamGB -lt 4) {
        $report.Warnings += "RAM terdeteksi ($($report.RamGB) GB) di bawah rekomendasi 4 GB."
    }

    # Validasi Ruang Disk
    if ($report.DiskFreeGB -lt 5) {
        $report.IsEligible = $false
        $report.Errors += "Ruang kosong disk $TargetDrive ($($report.DiskFreeGB) GB) kurang dari 5 GB."
    } elseif ($report.DiskFreeGB -lt 20) {
        $report.Warnings += "Ruang kosong disk $TargetDrive ($($report.DiskFreeGB) GB) di bawah rekomendasi 20 GB."
    }

    # Validasi Port
    if (-not $report.PortAvailable) {
        $report.Warnings += "Port $TargetPort sedang digunakan oleh layanan lain. Sistem akan dialihkan ke port alternatif."
    }

    # Validasi VC++ Runtime
    if (-not $report.VcRedistInstalled) {
        $report.Warnings += "Microsoft Visual C++ 2015-2022 Redistributable (x64) tidak terdeteksi. Apache/PHP mungkin membutuhkan pustaka ini."
    }

    return $report
}

