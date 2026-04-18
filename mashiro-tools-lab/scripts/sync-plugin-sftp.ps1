param(
    [Parameter(Mandatory = $true)]
    [string]$HostName,

    [Parameter(Mandatory = $true)]
    [string]$UserName,

    [Parameter(Mandatory = $true)]
    [string]$RemotePluginPath,

    [Parameter(Mandatory = $true)]
    [string]$PrivateKeyPath,

    # wp-content/plugins 直下のフォルダ名（例: mtl-conversation-tool, google-site-kit）
    [string]$PluginSubfolder = 'mtl-conversation-tool',

    [switch]$Force
)

$ErrorActionPreference = "Stop"

$pluginPath = Join-Path $PSScriptRoot "..\wp-content\plugins\$PluginSubfolder"
if (-not (Test-Path $pluginPath)) {
    throw "Plugin folder not found: $pluginPath"
}
$pluginPath = (Resolve-Path $pluginPath).Path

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

Remove-BomFromPhpFiles -RootPath $pluginPath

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

$scriptPath = Join-Path $env:TEMP "winscp-sync-plugin-script.txt"
$scriptContent = @"
option batch on
option confirm off
open sftp://$UserName@$HostName/ -privatekey="$PrivateKeyPath" -hostkey=*
synchronize remote -mirror -criteria=$criteria $pluginPath $RemotePluginPath
exit
"@

Set-Content -Path $scriptPath -Value $scriptContent -Encoding UTF8

try {
    & $winScpCommand "/script=$scriptPath"
}
finally {
    Remove-Item -Path $scriptPath -ErrorAction SilentlyContinue
}
