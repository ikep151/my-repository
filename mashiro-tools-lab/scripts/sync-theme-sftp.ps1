param(
    [Parameter(Mandatory = $true)]
    [string]$HostName,

    [Parameter(Mandatory = $true)]
    [string]$UserName,

    [Parameter(Mandatory = $true)]
    [string]$RemoteThemePath,

    [Parameter(Mandatory = $true)]
    [string]$PrivateKeyPath,

    # If set: always upload all files (slow with many images). Default: checksum.
    [switch]$Force
)

$ErrorActionPreference = "Stop"

$themePath = Join-Path $PSScriptRoot "..\wp-content\themes\mashiro-tools-lab-theme"
$themePath = (Resolve-Path $themePath).Path

function Remove-BomFromPhpFiles {
    param(
        [Parameter(Mandatory = $true)]
        [string]$RootPath
    )

    $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
    $targets = Get-ChildItem -Path $RootPath -Recurse -File -Filter "*.php"
    $fixedCount = 0

    foreach ($file in $targets) {
        $bytes = [System.IO.File]::ReadAllBytes($file.FullName)
        if ($bytes.Length -ge 3 -and $bytes[0] -eq 239 -and $bytes[1] -eq 187 -and $bytes[2] -eq 191) {
            $text = [System.IO.File]::ReadAllText($file.FullName)
            [System.IO.File]::WriteAllText($file.FullName, $text, $utf8NoBom)
            $fixedCount++
        }
    }

    if ($fixedCount -gt 0) {
        Write-Host "Removed BOM from $fixedCount PHP file(s)."
    }
}

Remove-BomFromPhpFiles -RootPath $themePath

$winScpCommand = (Get-Command winscp.com -ErrorAction SilentlyContinue).Source
if (-not $winScpCommand) {
    $fallbackPath = Join-Path $env:LOCALAPPDATA "Programs\WinSCP\WinSCP.com"
    if (Test-Path $fallbackPath) {
        $winScpCommand = $fallbackPath
    }
}
if (-not $winScpCommand) {
    throw "winscp.com not found. Install WinSCP and add it to PATH."
}
if (-not (Test-Path $PrivateKeyPath)) {
    throw "Private key not found: $PrivateKeyPath"
}

$criteria = if ($Force) { "none" } else { "checksum" }

$scriptPath = Join-Path $env:TEMP "winscp-sync-script.txt"
$scriptContent = @"
option batch on
option confirm off
open sftp://$UserName@$HostName/ -privatekey="$PrivateKeyPath" -hostkey=*
# criteria checksum or none (-Force)
synchronize remote -mirror -criteria=$criteria $themePath $RemoteThemePath
exit
"@

Set-Content -Path $scriptPath -Value $scriptContent -Encoding UTF8

try {
    & $winScpCommand "/script=$scriptPath"
}
finally {
    Remove-Item -Path $scriptPath -ErrorAction SilentlyContinue
}
