<#
.SYNOPSIS
    Skrip Pemeriksa Prasyarat Sistem SIPANDA (Mode --cek)
    Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Memeriksa kesiapan perangkat keras, sistem operasi, hak akses, ruang penyimpanan,
    dan ketersediaan port jaringan sebelum pemasangan aplikasi SIPANDA.
    Dapat dijalankan langsung oleh petugas non-teknis.
#>

[CmdletBinding()]
param (
    [string]$TargetDrive = "C:",
    [string]$OutputFile = "$([Environment]::GetFolderPath('Desktop'))\LAPORAN-PRASYARAT-SIPANDA.txt"
)

$totalErrors = 0
$totalWarnings = 0
$reportLines = @()

function Add-ReportLine([string]$text) {
    Write-Host $text
    $script:reportLines += $text
}

function Format-Status([string]$status) {
    switch ($status) {
        "PASS"    { return "[LULUS]     " }
        "WARN"    { return "[PERINGATAN]" }
        "FAIL"    { return "[GAGAL]     " }
        default   { return "[INFO]      " }
    }
}

function Get-WindowsFriendlyName([int]$build, [string]$rawProductName = "") {
    # Windows 11 dirilis resmi mulai Build 22000 (21H2) ke atas (mis. 22621, 22631, 26100, 26200 dll).
    # Microsoft mempertahankan ProductName 'Windows 10 ...' di registri untuk kompatibilitas aplikasi lama.
    if ($build -ge 22000) {
        if ($rawProductName -match "Windows 10") {
            return ($rawProductName -replace "Windows 10", "Windows 11")
        } elseif (-not [string]::IsNullOrWhiteSpace($rawProductName) -and $rawProductName -notmatch "Windows 10/11") {
            return $rawProductName
        }
        return "Windows 11 (Build $build)"
    }
    
    # Windows 10 (Build 10240 s.d. 21999)
    if (-not [string]::IsNullOrWhiteSpace($rawProductName) -and $rawProductName -notmatch "Windows 10/11") {
        return $rawProductName
    }
    return "Windows 10 (Build $build)"
}

Add-ReportLine "================================================================================"
Add-ReportLine "       LAPORAN PEMERIKSAAN KELAYAKAN SISTEM SIPANDA (MODE --CEK)               "
Add-ReportLine "         Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                    "
Add-ReportLine "================================================================================"
Add-ReportLine "Waktu Pemeriksaan : $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')"
Add-ReportLine "Nama Komputer     : $env:COMPUTERNAME"
Add-ReportLine "Nama Pengguna     : $env:USERNAME"
Add-ReportLine "--------------------------------------------------------------------------------"
Add-ReportLine ""

# 1. Cek Hak Akses Administrator
Add-ReportLine "1. HAK AKSES SISTEM"
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if ($isAdmin) {
    Add-ReportLine ("$(Format-Status 'PASS') Hak Akses: Administrator terverifikasi.")
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Hak Akses: Berjalan sebagai Pengguna Standar (Non-Elevated).")
    Add-ReportLine ("              Pemasangan installer nanti wajib dijalankan dengan 'Run as administrator'.")
    $totalWarnings++
}
Add-ReportLine ""

# 2. Cek Sistem Operasi & Arsitektur
Add-ReportLine "2. SISTEM OPERASI & ARSITEKTUR"
$is64Bit = [Environment]::Is64BitOperatingSystem
$osVersion = [System.Environment]::OSVersion.Version
$osBuild = $osVersion.Build

# Baca Nama Windows dari Registry & tentukan nama ramah berdasarkan nomor build
$osProductName = "Windows 10/11"
try {
    $regKey = Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion" -ErrorAction SilentlyContinue
    if ($regKey -and $regKey.ProductName) {
        $osProductName = $regKey.ProductName
    }
} catch {}

$osDisplayName = Get-WindowsFriendlyName -build $osBuild -rawProductName $osProductName

if ($is64Bit) {
    Add-ReportLine ("$(Format-Status 'PASS') Arsitektur OS: 64-bit ($([IntPtr]::Size * 8)-bit)")
} else {
    Add-ReportLine ("$(Format-Status 'FAIL') Arsitektur OS: 32-bit terdeteksi. SIPANDA mewajibkan Windows 64-bit.")
    $totalErrors++
}

# Windows 10/11 Build 17763 (Version 1809) atau lebih tinggi
if ($osBuild -ge 17763) {
    Add-ReportLine ("$(Format-Status 'PASS') Versi Windows: $osDisplayName (Build $osBuild) memenuhi syarat minimum.")
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Versi Windows: $osDisplayName (Build $osBuild). Disarankan Windows 10/11 Build 17763 ke atas.")
    $totalWarnings++
}
Add-ReportLine ""

# 3. Cek Memori RAM
Add-ReportLine "3. MEMORI SISTEM (RAM)"
$totalRamGB = 0
try {
    Add-Type @"
    using System;
    using System.Runtime.InteropServices;
    public class SpionMemoryProbe {
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Auto)]
        public class MEMORYSTATUSEX {
            public uint dwLength;
            public uint dwMemoryLoad;
            public ulong ullTotalPhys;
            public ulong ullAvailPhys;
            public ulong ullTotalPageFile;
            public ulong ullAvailPageFile;
            public ulong ullTotalVirtual;
            public ulong ullAvailVirtual;
            public ulong ullAvailExtendedVirtual;
            public MEMORYSTATUSEX() { this.dwLength = (uint)Marshal.SizeOf(typeof(MEMORYSTATUSEX)); }
        }
        [return: MarshalAs(UnmanagedType.Bool)]
        [DllImport("kernel32.dll", CharSet = CharSet.Auto, SetLastError = true)]
        public static extern bool GlobalMemoryStatusEx([In, Out] MEMORYSTATUSEX lpBuffer);
        public static ulong GetTotalPhysicalMemory() {
            MEMORYSTATUSEX stat = new MEMORYSTATUSEX();
            if (GlobalMemoryStatusEx(stat)) return stat.ullTotalPhys;
            return 0;
        }
    }
"@ -ErrorAction SilentlyContinue
    $totalRamBytes = [SpionMemoryProbe]::GetTotalPhysicalMemory()
    $totalRamGB = [math]::Round($totalRamBytes / 1GB, 2)
} catch {}

if ($totalRamGB -ge 3.8) {
    Add-ReportLine ("$(Format-Status 'PASS') Kapasitas RAM: $totalRamGB GB (Minimal 4 GB terpenuhi).")
} elseif ($totalRamGB -gt 0) {
    Add-ReportLine ("$(Format-Status 'WARN') Kapasitas RAM: $totalRamGB GB. Disarankan minimal 4 GB untuk performa optimal.")
    $totalWarnings++
} else {
    Add-ReportLine ("$(Format-Status 'INFO') Informasi RAM tidak dapat dibaca langsung. Pastikan RAM fisik minimal 4 GB.")
}
Add-ReportLine ""

# 4. Cek Ruang Disk
Add-ReportLine "4. RUANG PENYIMPANAN DISK"
$driveLetter = ($TargetDrive.TrimEnd('\').TrimEnd(':') + ":\").ToUpper()
$targetDriveObj = $null
try {
    $allDrives = [System.IO.DriveInfo]::GetDrives()
    foreach ($d in $allDrives) {
        if ($d.Name.ToUpper().StartsWith($driveLetter.Substring(0, 1))) {
            $targetDriveObj = $d
            break
        }
    }
} catch {}

if ($targetDriveObj -and $targetDriveObj.IsReady) {
    $freeSpaceGB = [math]::Round($targetDriveObj.TotalFreeSpace / 1GB, 2)
    $totalSpaceGB = [math]::Round($targetDriveObj.TotalSize / 1GB, 2)
    if ($freeSpaceGB -ge 20) {
        Add-ReportLine ("$(Format-Status 'PASS') Drive $driveLetter : Ruang Bebas $freeSpaceGB GB dari $totalSpaceGB GB (Minimal 20 GB terpenuhi).")
    } elseif ($freeSpaceGB -ge 10) {
        Add-ReportLine ("$(Format-Status 'WARN') Drive $driveLetter : Ruang Bebas $freeSpaceGB GB. Disarankan menyediakan minimal 20 GB untuk database & backup.")
        $totalWarnings++
    } else {
        Add-ReportLine ("$(Format-Status 'FAIL') Drive $driveLetter : Ruang Bebas hanya $freeSpaceGB GB. Ruang tidak mencukupi untuk operasional data SIPANDA.")
        $totalErrors++
    }
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Drive target $driveLetter tidak dapat diperiksa. Pastikan drive tersedia.")
    $totalWarnings++
}
Add-ReportLine ""

# 5. Cek Ketersediaan Port Jaringan (Port 80 & 8080)
Add-ReportLine "5. KETERSEDIAAN PORT JARINGAN"
function Test-PortAvailable([int]$port) {
    $available = $true
    try {
        $tcpListener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Any, $port)
        $tcpListener.Start()
        $tcpListener.Stop()
    } catch {
        $available = $false
    }
    return $available
}

$port80Available = Test-PortAvailable 80
$port8080Available = Test-PortAvailable 8080

if ($port80Available) {
    Add-ReportLine ("$(Format-Status 'PASS') Port 80 (Default HTTP): Bebas dan siap digunakan.")
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Port 80 sedang dipakai aplikasi lain (mis. IIS / System).")
    if ($port8080Available) {
        Add-ReportLine ("$(Format-Status 'PASS') Port 8080 (Alternatif Otomatis): Bebas dan siap digunakan oleh pemasang SIPANDA.")
    } else {
        Add-ReportLine ("$(Format-Status 'FAIL') Port 80 dan 8080 keduanya terpakai. Harap sediakan satu port bebas.")
        $totalErrors++
    }
}
Add-ReportLine ""

# 6. Cek Visual C++ Redistributable 2015-2022 (x64)
Add-ReportLine "6. RUNTIME VISUAL C++ (x64)"
$vcInstalled = $false
$vcKeys = @(
    "HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64",
    "HKLM:\SOFTWARE\Classes\Installer\Dependencies\VC,redist.x64,amd64,14.0,bundle",
    "HKLM:\SOFTWARE\WOW6432Node\Microsoft\VisualStudio\14.0\VC\Runtimes\X64"
)
foreach ($key in $vcKeys) {
    if (Test-Path $key) {
        $installedVal = Get-ItemProperty -Path $key -Name "Installed" -ErrorAction SilentlyContinue
        if ($installedVal -and $installedVal.Installed -eq 1) {
            $vcInstalled = $true
            break
        }
    }
}

if ($vcInstalled) {
    Add-ReportLine ("$(Format-Status 'PASS') Microsoft Visual C++ 2015-2022 Redistributable (x64) terinstal di sistem.")
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Runtime Visual C++ 2015-2022 belum terdeteksi. Pemasang offline akan memasangnya otomatis.")
    $totalWarnings++
}
Add-ReportLine ""

# 7. Informasi Jaringan Lokal (IP Address)
Add-ReportLine "7. INFORMASI JARINGAN LOKAL (LAN)"
$ipList = @()
try {
    $ipList = [System.Net.Dns]::GetHostAddresses([System.Net.Dns]::GetHostName()) | 
        Where-Object { $_.AddressFamily -eq 'InterNetwork' -and $_.ToString() -notlike '127.*' -and $_.ToString() -notlike '169.254.*' } |
        Select-Object -ExpandProperty IPAddressToString
} catch {}

if ($ipList -and $ipList.Count -gt 0) {
    foreach ($ip in $ipList) {
        $portTarget = if ($port80Available) { 80 } else { 8080 }
        $urlDisplay = if ($portTarget -eq 80) { "http://$ip" } else { "http://${ip}:${portTarget}" }
        Add-ReportLine ("$(Format-Status 'INFO') IP Address LAN terdeteksi : $urlDisplay")
    }
    Add-ReportLine ("$(Format-Status 'INFO') Catatan: Atur IP ini sebagai IP Statis / DHCP Reservation pada router Lapas.")
} else {
    Add-ReportLine ("$(Format-Status 'WARN') Belum terdeteksi IP LAN aktif. Pastikan kabel jaringan PC server terpasang.")
    $totalWarnings++
}
Add-ReportLine ""

# KESIMPULAN
Add-ReportLine "================================================================================"
Add-ReportLine "                            KESIMPULAN KELAYAKAN                                "
Add-ReportLine "================================================================================"
if ($totalErrors -eq 0 -and $totalWarnings -eq 0) {
    Add-ReportLine "HASIL: [SANGAT LAYAK] Komputer ini 100% siap untuk dipasang aplikasi SIPANDA."
} elseif ($totalErrors -eq 0) {
    Add-ReportLine "HASIL: [LAYAK] Sistem siap dipasang (catatan peringatan akan ditangani otomatis oleh pemasang)."
} else {
    Add-ReportLine "HASIL: [TIDAK LAYAK] Ditemukan $totalErrors kendala kritis yang perlu diperbaiki sebelum pemasangan."
}
Add-ReportLine "================================================================================"
Add-ReportLine "Laporan ini disimpan di: $OutputFile"

# Simpan berkas teks laporan
try {
    $script:reportLines | Out-File -FilePath $OutputFile -Encoding UTF8 -Force
} catch {
    $fallbackFile = "$PSScriptRoot\LAPORAN-PRASYARAT-SIPANDA.txt"
    $script:reportLines | Out-File -FilePath $fallbackFile -Encoding UTF8 -Force
}

if ($totalErrors -gt 0) {
    exit 1
} else {
    exit 0
}
