param(
    [string]$Version = "1.0.0"
)

$ErrorActionPreference = "Stop"
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Split-Path -Parent $scriptDir
$binDir = Join-Path $repoRoot "bin"
if (!(Test-Path $binDir)) { New-Item -ItemType Directory -Path $binDir | Out-Null }

Push-Location $scriptDir
try {
    Write-Host "Running Go unit tests..." -ForegroundColor Cyan
    go test ./...
    if ($LASTEXITCODE -ne 0) { throw "go test failed" }

    Write-Host "Building smartdata-agent Linux (amd64) v$Version..." -ForegroundColor Cyan
    $env:GOOS = "linux"
    $env:GOARCH = "amd64"
    $env:CGO_ENABLED = "0"
    go build -trimpath -ldflags "-s -w -X main.Version=$Version" -o (Join-Path $binDir "smartdata-agent-linux-amd64") ./cmd/smartdata-agent
    if ($LASTEXITCODE -ne 0) { throw "linux build failed" }

    Write-Host "Building smartdata-agent Windows (amd64) v$Version..." -ForegroundColor Cyan
    $env:GOOS = "windows"
    $env:GOARCH = "amd64"
    $env:CGO_ENABLED = "0"
    go build -trimpath -ldflags "-s -w -X main.Version=$Version" -o (Join-Path $binDir "smartdata-agent-windows-amd64.exe") ./cmd/smartdata-agent
    if ($LASTEXITCODE -ne 0) { throw "windows build failed" }

    Remove-Item Env:GOOS, Env:GOARCH, Env:CGO_ENABLED -ErrorAction SilentlyContinue
    Write-Host "Done: bin/smartdata-agent-linux-amd64 & bin/smartdata-agent-windows-amd64.exe" -ForegroundColor Green
}
finally {
    Remove-Item Env:GOOS, Env:GOARCH, Env:CGO_ENABLED -ErrorAction SilentlyContinue
    Pop-Location
}
