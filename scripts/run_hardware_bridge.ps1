param(
    [string]$Port = "",
    [string]$Url = "http://127.0.0.1:8000",
    [string]$Token = "",
    [switch]$Mock
)

$ErrorActionPreference = "Stop"

$bridgeDir = Join-Path $PSScriptRoot "..\hardware_bridge"
$targetBase = if ($env:CARGO_TARGET_DIR) { $env:CARGO_TARGET_DIR } else { Join-Path $bridgeDir "target" }
$bin = Join-Path $targetBase "release\hardware_bridge.exe"

if (-not (Test-Path $bin)) {
    Push-Location $bridgeDir
    try {
        cargo build --release
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    } finally {
        Pop-Location
    }
}

$argsList = @("--url", $Url)
if ($Port) { $argsList += @("--port", $Port) }
if ($Token) { $argsList += @("--token", $Token) }
if ($Mock) { $argsList += "--mock" }

& $bin @argsList
exit $LASTEXITCODE
