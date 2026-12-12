<#
.SYNOPSIS
    Pemeriksaan Ketersediaan Port Jaringan
    SIPANDA — Lapas Kelas II Banjarmasin
.DESCRIPTION
    Menyediakan fungsi pengecekan ketersediaan port dan fallback port otomatis.
#>

$libDir = $PSScriptRoot
. "$libDir\Common.ps1"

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

