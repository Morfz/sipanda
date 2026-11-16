<#
.SYNOPSIS
    Skrip Pemeriksaan Kelayakan Sistem (Alias Ringkas)
    SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
.DESCRIPTION
    Menjalankan cek-prasyarat.ps1 dengan penulisan log terpusat ke C:\SIPANDA-Data\logs\cek.log.
#>

[CmdletBinding()]
param (
    [string]$OutputFile = ""
)

$ErrorActionPreference = "Stop"

$scriptDir = $PSScriptRoot
$logDir = "C:\SIPANDA-Data\logs"
if (!(Test-Path $logDir)) {
    try { New-Item -ItemType Directory -Path $logDir -Force | Out-Null } catch {}
}

if ([string]::IsNullOrEmpty($OutputFile)) {
    $OutputFile = if (Test-Path $logDir) { "$logDir\cek.log" } else { "$env:TEMP\SIPANDA-CEK.txt" }
}

$cekScript = "$scriptDir\cek-prasyarat.ps1"
if (!(Test-Path $cekScript)) {
    throw "Skrip pemeriksa prasyarat tidak ditemukan di: $cekScript"
}

& "$cekScript" -OutputFile $OutputFile
exit $LASTEXITCODE
