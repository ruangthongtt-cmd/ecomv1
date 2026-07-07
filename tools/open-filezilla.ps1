# Open FileZilla with site from deploy/deploy.ftp.json (manual upload / compare dirs).
# Usage: powershell -ExecutionPolicy Bypass -File tools\open-filezilla.ps1

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$configPath = Join-Path $root 'deploy\deploy.ftp.json'

if (-not (Test-Path $configPath)) {
    Write-Error "Missing deploy/deploy.ftp.json"
}

$config = Get-Content $configPath -Raw | ConvertFrom-Json
$local = if ($config.localPath) { $config.localPath } else { $root }

$filezilla = @(
    "${env:ProgramFiles}\FileZilla FTP Client\filezilla.exe",
    "${env:ProgramFiles(x86)}\FileZilla FTP Client\filezilla.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1

if (-not $filezilla) {
    Write-Error "FileZilla not found. Install from https://filezilla-project.org"
}

$user = [uri]::EscapeDataString($config.username)
$pass = [uri]::EscapeDataString($config.password)
$port = if ($config.port) { $config.port } else { 21 }
$url = "ftp://${user}:${pass}@$($config.host):$port$($config.remotePath)"

Write-Host "Opening FileZilla -> $($config.host):$port$($config.remotePath)"
Write-Host "Local folder: $local"
Write-Host "Tip: Server > Compare directories — upload only files that differ."
Start-Process -FilePath $filezilla -ArgumentList $url, $local
