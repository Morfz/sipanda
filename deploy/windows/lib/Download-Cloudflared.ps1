$binDir = Join-Path $PSScriptRoot "..\bin"
if (-not (Test-Path $binDir)) { New-Item -ItemType Directory -Path $binDir -Force | Out-Null }
$targetExe = Join-Path $binDir "cloudflared.exe"

if (-not (Test-Path $targetExe)) {
    Write-Host "Mengunduh Cloudflare Tunnel (cloudflared.exe)..." -ForegroundColor Cyan
    $url = "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe"
    try {
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls13
        $webClient = New-Object System.Net.WebClient
        $webClient.DownloadFile($url, $targetExe)
        Write-Host "Berhasil mengunduh cloudflared.exe!" -ForegroundColor Green
    } catch {
        Write-Host "Gagal mengunduh: $_" -ForegroundColor Red
    }
} else {
    Write-Host "cloudflared.exe sudah tersedia." -ForegroundColor Green
}
