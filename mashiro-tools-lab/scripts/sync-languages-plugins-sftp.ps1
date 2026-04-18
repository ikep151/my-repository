param(
    [Parameter(Mandatory = $true)]
    [string]$HostName,
    [Parameter(Mandatory = $true)]
    [string]$UserName,
    [Parameter(Mandatory = $true)]
    [string]$PrivateKeyPath,
    [switch]$Force
)

$ErrorActionPreference = "Stop"

$local = Join-Path $PSScriptRoot "..\wp-content\languages\plugins"
if (-not (Test-Path $local)) {
    throw "Local folder not found: $local"
}
$local = (Resolve-Path $local).Path
$remote = "/home/akhdgxps/public_html/wp-content/languages/plugins"

$winScpCommand = (Get-Command winscp.com -ErrorAction SilentlyContinue).Source
if (-not $winScpCommand) {
    $fallbackPath = Join-Path $env:LOCALAPPDATA "Programs\WinSCP\WinSCP.com"
    if (Test-Path $fallbackPath) {
        $winScpCommand = $fallbackPath
    }
}
if (-not $winScpCommand) {
    throw "winscp.com not found."
}
if (-not (Test-Path $PrivateKeyPath)) {
    throw "Private key not found: $PrivateKeyPath"
}

$criteria = if ($Force) { "none" } else { "checksum" }

$scriptPath = Join-Path $env:TEMP "winscp-sync-lang-plugins.txt"
$scriptContent = @"
option batch on
option confirm off
open sftp://$UserName@$HostName/ -privatekey="$PrivateKeyPath" -hostkey=*
option batch continue
mkdir "/home/akhdgxps/public_html/wp-content/languages"
mkdir "/home/akhdgxps/public_html/wp-content/languages/plugins"
option batch on
synchronize remote -mirror -criteria=$criteria "$local" "$remote"
exit
"@

Set-Content -Path $scriptPath -Value $scriptContent -Encoding UTF8
try {
    & $winScpCommand "/script=$scriptPath"
}
finally {
    Remove-Item -Path $scriptPath -ErrorAction SilentlyContinue
}
