# FTP deploy via WinSCP (recommended on Windows).
# Usage:  powershell -ExecutionPolicy Bypass -File tools\deploy.ps1
# Prereq: Install WinSCP https://winscp.net

param(
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$configPath = Join-Path $root 'deploy\deploy.ftp.json'

if (-not (Test-Path $configPath)) {
    Write-Error "Missing deploy/deploy.ftp.json - copy from deploy/deploy.ftp.example.json"
}

$config = Get-Content $configPath -Raw | ConvertFrom-Json

$winscp = @(
    "${env:ProgramFiles}\WinSCP\WinSCP.com",
    "${env:ProgramFiles(x86)}\WinSCP\WinSCP.com",
    "${env:LOCALAPPDATA}\Programs\WinSCP\WinSCP.com"
) | Where-Object { Test-Path $_ } | Select-Object -First 1

if (-not $winscp) {
    Write-Host "WinSCP not found." -ForegroundColor Yellow
    Write-Host "Options:" -ForegroundColor Yellow
    Write-Host "  1. Auto upload changed files:  powershell -File tools\deploy-changed.ps1"
    Write-Host "  2. FileZilla (manual compare):   powershell -File tools\open-filezilla.ps1"
    Write-Host "  3. Install WinSCP for full sync: https://winscp.net"
    exit 1
}

$host_ = $config.host
$port = if ($config.port) { $config.port } else { 21 }
$user = $config.username
$pass = $config.password
$local = if ($config.localPath) { $config.localPath } else { $root }
$remote = if ($config.remotePath) { $config.remotePath } else { '/' }

# WinSCP filemask: exclude uploads, local secrets, git, logs
$filemask = '|.git\;deploy\;bulk_debug.log;database.local.php;app.local.php;deploy.ftp.json;assets/uploads/*;server-check.php'

$syncCmd = 'synchronize remote "' + $local + '" "' + $remote + '"'
if ($DryRun) { $syncCmd += ' -preview' }
$syncCmd += ' -criteria=time -filemask="' + $filemask + '"'

$scriptLines = @(
    'option batch on',
    'option confirm off',
    ('open ftp://{0}:{1}@{2}:{3}/ -passive=on' -f $user, $pass, $host_, $port),
    $syncCmd,
    'exit'
)
$scriptFile = Join-Path $env:TEMP 'rt-ecom-winscp-deploy.txt'
$scriptLines | Set-Content -Path $scriptFile -Encoding ASCII

Write-Host "Deploying to $host_ (port $port) -> $remote"
if ($DryRun) { Write-Host 'DRY RUN (preview only)' -ForegroundColor Cyan }

& $winscp "/script=$scriptFile"
$code = $LASTEXITCODE
Remove-Item $scriptFile -Force -ErrorAction SilentlyContinue

if ($code -ne 0) { exit $code }
Write-Host 'Done.' -ForegroundColor Green
Write-Host 'Note: config/database.local.php and config/app.local.php on server are NOT uploaded.'
