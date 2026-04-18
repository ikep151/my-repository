#Requires -Version 5.1
<#
.SYNOPSIS
  After the Android emulator is running (unlocked home screen), open
  https://mashirotools.net/ in the default browser (usually Chrome on Play image).

.PARAMETER Url
    Override URL (default: mashiro site home).

.PARAMETER DeviceWaitSeconds
    Max seconds to wait for any adb device (emulator or USB). Default 180.
#>
param(
    [string] $Url = 'https://mashirotools.net/',
    [int] $DeviceWaitSeconds = 180
)

$ErrorActionPreference = 'Stop'
$sdk = if ($env:ANDROID_HOME -and (Test-Path $env:ANDROID_HOME)) { $env:ANDROID_HOME } else { Join-Path $env:LOCALAPPDATA 'Android\Sdk' }
$adb = Join-Path $sdk 'platform-tools\adb.exe'
if (-not (Test-Path $adb)) {
    Write-Error "adb not found. Run scripts\install-android-sdk.ps1 or set ANDROID_HOME."
    exit 1
}

Write-Host "Waiting for adb device (max ${DeviceWaitSeconds}s). Start the AVD from Android Studio > Device Manager if empty..."
$deviceDeadline = (Get-Date).AddSeconds($DeviceWaitSeconds)
do {
    $lines = & $adb devices 2>$null | Where-Object { $_ -match '\tdevice$' }
    if ($lines) { break }
    Start-Sleep -Seconds 2
} while ((Get-Date) -lt $deviceDeadline)
if (-not $lines) {
    Write-Error @"
No adb device appeared within ${DeviceWaitSeconds}s.

1) Android Studio > Device Manager > Play (triangle) on your AVD
2) Wait until the emulator window stays open (not instant exit)
3) PC PowerShell: & '$adb' devices   (should list emulator-5554 ... device)
4) Run this script again
"@
    exit 1
}
Write-Host 'Waiting for boot_completed=1...'
$deadline = (Get-Date).AddMinutes(8)
do {
    Start-Sleep -Seconds 3
    $bc = (& $adb shell getprop sys.boot_completed 2>$null | Out-String).Trim()
    if ($bc -eq '1') { break }
} while ((Get-Date) -lt $deadline)
if ($bc -ne '1') {
    Write-Warning 'boot_completed not 1 yet; trying to open URL anyway.'
}

# Prefer explicit Chrome on Google APIs / Play images
$chrome = 'com.android.chrome/com.google.android.apps.chrome.Main'
$pmOut = & $adb shell pm path com.android.chrome 2>&1
$hasChrome = ($pmOut | Out-String) -match 'package:'
if ($hasChrome) {
    & $adb shell am start -n $chrome -a android.intent.action.VIEW -d $Url
} else {
    & $adb shell am start -a android.intent.action.VIEW -d $Url
}
Write-Host "Sent VIEW intent: $Url"
