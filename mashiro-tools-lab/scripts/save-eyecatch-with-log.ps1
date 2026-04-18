#Requires -Version 5.1
<#
.SYNOPSIS
  Save eyecatch image and append JSONL log.

.DESCRIPTION
  Copies a generated image to destination and records metadata to
  docs/eyecatch-generation-log.jsonl for reproducibility.

.EXAMPLE
  .\scripts\save-eyecatch-with-log.ps1 `
    -SourceImage "C:\tmp\eyecatch.png" `
    -DestinationImage "C:\repo\mashiro-tools-lab\wp-content\uploads\2026\04\eyecatch-ai-mashiro-remover-sd-happy-v001.png" `
    -Title "AIましろりむーばー ベータ告知" `
    -Model "gpt-image-1" `
    -Prompt "..." `
    -Notes "first draft"
#>
param(
    [Parameter(Mandatory = $true)]
    [string]$SourceImage,

    [Parameter(Mandatory = $true)]
    [string]$DestinationImage,

    [Parameter(Mandatory = $false)]
    [string]$Title = '',

    [Parameter(Mandatory = $false)]
    [string]$Model = '',

    [Parameter(Mandatory = $false)]
    [string]$Prompt = '',

    [Parameter(Mandatory = $false)]
    [string]$Notes = ''
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $SourceImage)) {
    throw "Source image not found: $SourceImage"
}

$destDir = Split-Path -Parent $DestinationImage
if (-not (Test-Path -LiteralPath $destDir)) {
    New-Item -ItemType Directory -Path $destDir -Force | Out-Null
}

Copy-Item -LiteralPath $SourceImage -Destination $DestinationImage -Force

$srcHash = (Get-FileHash -LiteralPath $SourceImage -Algorithm SHA256).Hash
$dstHash = (Get-FileHash -LiteralPath $DestinationImage -Algorithm SHA256).Hash
$dstItem = Get-Item -LiteralPath $DestinationImage

$workspaceRoot = Split-Path -Parent $PSScriptRoot
$logPath = Join-Path $workspaceRoot 'docs\eyecatch-generation-log.jsonl'
$logDir = Split-Path -Parent $logPath
if (-not (Test-Path -LiteralPath $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}

$entry = [ordered]@{
    timestamp_iso     = (Get-Date).ToString('o')
    source_image      = $SourceImage
    destination_image = $DestinationImage
    destination_bytes = $dstItem.Length
    source_sha256     = $srcHash
    destination_sha256 = $dstHash
    title             = $Title
    model             = $Model
    prompt            = $Prompt
    notes             = $Notes
}

($entry | ConvertTo-Json -Compress) | Add-Content -LiteralPath $logPath -Encoding UTF8

Write-Host "Saved image: $DestinationImage"
Write-Host "Appended log: $logPath"
