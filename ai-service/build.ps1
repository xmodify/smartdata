param(
    [string]$Version = "1.1.2"
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$BinDir = Join-Path $Root "bin"
New-Item -ItemType Directory -Force -Path $BinDir | Out-Null

Push-Location $PSScriptRoot
try {
    Write-Host "Running Go vet & unit tests..." -ForegroundColor Cyan
    go vet ./...
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    go test -count=1 ./...
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    $ldflags = "-s -w -X main.Version=$Version"

    Write-Host "Building Linux amd64 binary (AlmaLinux production)..." -ForegroundColor Cyan
    $env:CGO_ENABLED = "0"
    $env:GOOS = "linux"
    $env:GOARCH = "amd64"
    $linuxOut = Join-Path $BinDir "smartdata-ai-linux-amd64"
    go build -trimpath -ldflags $ldflags -o $linuxOut ./cmd/ai-service
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    Write-Host "Building Windows amd64 binary (local dev)..." -ForegroundColor Cyan
    $env:GOOS = "windows"
    $env:GOARCH = "amd64"
    $winOut = Join-Path $BinDir "smartdata-ai-windows-amd64.exe"
    go build -trimpath -ldflags $ldflags -o $winOut ./cmd/ai-service
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    Write-Host "Build complete:" -ForegroundColor Green
    Get-Item $linuxOut, $winOut | Select-Object Name, @{N='MB';E={[math]::Round($_.Length/1MB,2)}}, LastWriteTime | Format-Table -AutoSize
} finally {
    Remove-Item Env:GOOS -ErrorAction SilentlyContinue
    Remove-Item Env:GOARCH -ErrorAction SilentlyContinue
    Remove-Item Env:CGO_ENABLED -ErrorAction SilentlyContinue
    Pop-Location
}
