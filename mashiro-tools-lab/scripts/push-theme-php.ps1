# Upload theme PHP files with unconditional PUT (when sync skips same-size edits).
param(
    [Parameter(Mandatory = $true)]
    [string]$HostName,

    [Parameter(Mandatory = $true)]
    [string]$UserName,

    [Parameter(Mandatory = $true)]
    [string]$RemoteThemePath,

    [Parameter(Mandatory = $true)]
    [string]$PrivateKeyPath
)

$ErrorActionPreference = "Stop"

$themePath = Join-Path $PSScriptRoot "..\wp-content\themes\mashiro-tools-lab-theme"
$themePath = (Resolve-Path $themePath).Path
$remoteBase = $RemoteThemePath.TrimEnd("/").Replace("\", "/")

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
    if (Test-Path $fallbackPath) { $winScpCommand = $fallbackPath }
}
if (-not $winScpCommand) {
    throw "winscp.com not found. Install WinSCP and add it to PATH."
}
if (-not (Test-Path $PrivateKeyPath)) {
    throw "Private key not found: $PrivateKeyPath"
}

$relativePhp = @(
    "front-page.php",
    "functions.php",
    "header.php",
    "footer.php",
    "index.php",
    "page.php",
    "archive-software.php",
    "single-software.php",
    "templates\part-software-card.php"
)

$putLines = @()
foreach ($rel in $relativePhp) {
    $localFile = Join-Path $themePath $rel
    if (-not (Test-Path $localFile)) { continue }
    $remoteFile = ($remoteBase + "/" + $rel.Replace("\", "/"))
    $putLines += "put `"$localFile`" `"$remoteFile`""
}

$puts = $putLines -join "`n"
$scriptPath = Join-Path $env:TEMP "winscp-push-php.txt"
$scriptContent = @"
option batch on
option confirm off
open sftp://$UserName@$HostName/ -privatekey="$PrivateKeyPath" -hostkey=*
$puts
exit
"@

Set-Content -Path $scriptPath -Value $scriptContent -Encoding UTF8
try {
    & $winScpCommand "/script=$scriptPath"
}
finally {
    Remove-Item -Path $scriptPath -ErrorAction SilentlyContinue
}
