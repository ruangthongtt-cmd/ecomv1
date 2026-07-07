# Upload only git-changed files via FTP (curl). No WinSCP required.
# Usage:
#   powershell -ExecutionPolicy Bypass -File tools\deploy-changed.ps1
#   powershell -ExecutionPolicy Bypass -File tools\deploy-changed.ps1 -Since origin/main
#   powershell -ExecutionPolicy Bypass -File tools\deploy-changed.ps1 -DryRun

param(
    [string]$Since = 'HEAD',
    [switch]$DryRun,
    [switch]$IncludeUntracked
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$configPath = Join-Path $root 'deploy\deploy.ftp.json'

if (-not (Test-Path $configPath)) {
    Write-Error 'Missing deploy/deploy.ftp.json - copy from deploy/deploy.ftp.example.json'
}

$config = Get-Content $configPath -Raw | ConvertFrom-Json
$u = [uri]::EscapeDataString($config.username)
$p = [uri]::EscapeDataString($config.password)
$base = "ftp://${u}:${p}@$($config.host):$($config.port)$($config.remotePath)"

$skipPattern = '(^|/)(\.git|node_modules|deploy|assets/uploads)(/|$)|database\.local\.php$|app\.local\.php$|deploy\.ftp\.json$|bulk_debug\.log$|server-check\.php$'

$gitArgs = @('diff', '--name-only', '--diff-filter=ACMR', $Since)
if ($IncludeUntracked) {
    $gitArgs = @('status', '--porcelain')
}

Push-Location $root
try {
    if ($IncludeUntracked) {
        $raw = git status --porcelain
        $files = $raw | ForEach-Object {
            if ($_ -match '^\?\? (.+)$') { $matches[1] -replace '\\', '/' }
            elseif ($_ -match '^[ MADRCU][ MADRCU] (.+)$') { $matches[1] -replace '\\', '/' }
        } | Where-Object { $_ }
    } else {
        $files = git diff --name-only --diff-filter=ACMR $Since | ForEach-Object { $_ -replace '\\', '/' }
    }
} finally {
    Pop-Location
}

$files = $files | Where-Object { $_ -and $_ -notmatch $skipPattern } | Sort-Object -Unique

if (-not $files) {
    Write-Host "No changed files to deploy (since $Since)." -ForegroundColor Yellow
    exit 0
}

Write-Host "Deploy $($files.Count) file(s) to $($config.host)$($config.remotePath) (since $Since)"
if ($DryRun) {
    $files | ForEach-Object { Write-Host "  $_" }
    exit 0
}

$ok = 0
$fail = 0
foreach ($rel in $files) {
    $local = Join-Path $root ($rel -replace '/', '\')
    if (-not (Test-Path $local -PathType Leaf)) {
        Write-Host "SKIP (missing) $rel" -ForegroundColor DarkYellow
        continue
    }
    $url = "$base/$rel"
    $out = curl.exe -sS --ftp-create-dirs -T $local $url -w "%{http_code}" 2>&1
    $code = ($out | Select-Object -Last 1)
    if ($code -match '^2') {
        $ok++
        Write-Host "OK   $rel"
    } else {
        $fail++
        Write-Host "FAIL $rel -> $code" -ForegroundColor Red
    }
}

if ($fail -gt 0) {
    Write-Host "Done: $ok uploaded, $fail failed." -ForegroundColor Red
    exit 1
}
Write-Host "Done: $ok uploaded, $fail failed." -ForegroundColor Green
