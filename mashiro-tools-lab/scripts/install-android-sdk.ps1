#Requires -Version 5.1
<#
.SYNOPSIS
  Bootstrap Android SDK under %LOCALAPPDATA%\Android\Sdk (cmdline-tools, platform-tools,
  emulator, API 34 Google Play x86_64) using Java from Android Studio.

  Requires: Android Studio installed (winget: Google.AndroidStudio) for bundled JBR.

  Run once; safe to re-run (skips download if cmdline-tools already present).
#>
$ErrorActionPreference = 'Stop'

$sdk = Join-Path $env:LOCALAPPDATA 'Android\Sdk'
$jbr = 'C:\Program Files\Android\Android Studio\jbr'
$java = Join-Path $jbr 'bin\java.exe'
if (-not (Test-Path $java)) {
    Write-Error "JBR not found at $jbr. Install Android Studio first: winget install -e --id Google.AndroidStudio"
    exit 1
}

New-Item -ItemType Directory -Force -Path $sdk | Out-Null
$cmdlineBin = Join-Path $sdk 'cmdline-tools\latest\bin\sdkmanager.bat'
if (-not (Test-Path $cmdlineBin)) {
    $zip = Join-Path $env:TEMP 'android-cmdline-tools.zip'
    $url = 'https://dl.google.com/android/repository/commandlinetools-win-11076708_latest.zip'
    Write-Host "Downloading commandlinetools..."
    curl.exe -L --fail --retry 3 --max-time 600 -o $zip $url
    $stage = Join-Path $env:TEMP 'android-cmdline-extract'
    Remove-Item $stage -Recurse -Force -ErrorAction SilentlyContinue
    Expand-Archive -Path $zip -DestinationPath $stage -Force
    $inner = Join-Path $stage 'cmdline-tools'
    if (-not (Test-Path $inner)) { throw 'Unexpected zip layout' }
    $dest = Join-Path $sdk 'cmdline-tools\latest'
    New-Item -ItemType Directory -Force -Path (Split-Path $dest) | Out-Null
    if (Test-Path $dest) { Remove-Item $dest -Recurse -Force }
    Move-Item $inner $dest
    Remove-Item $stage -Recurse -Force -ErrorAction SilentlyContinue
}

$env:JAVA_HOME = $jbr
$env:ANDROID_SDK_ROOT = $sdk
$sm = Join-Path $sdk 'cmdline-tools\latest\bin\sdkmanager.bat'

Write-Host "Accepting licenses..."
1..100 | ForEach-Object { 'y' } | & $sm --sdk_root=$sdk --licenses | Out-Null

Write-Host "Installing packages (large download)..."
& $sm --sdk_root=$sdk @(
    'platform-tools',
    'emulator',
    'platforms;android-34',
    'system-images;android-34;google_apis_playstore;x86_64',
    'extras;google;Android_Emulator_Hypervisor_Driver'
)

$avds = & (Join-Path $sdk 'emulator\emulator.exe') -list-avds 2>$null
if (-not ($avds -match 'mtl_pixel_api34')) {
    Write-Host "Creating AVD mtl_pixel_api34..."
    $avdm = Join-Path $sdk 'cmdline-tools\latest\bin\avdmanager.bat'
    echo no | & $avdm create avd -n mtl_pixel_api34 --package 'system-images;android-34;google_apis_playstore;x86_64' --device pixel_6
}

[System.Environment]::SetEnvironmentVariable('ANDROID_HOME', $sdk, 'User')
[System.Environment]::SetEnvironmentVariable('ANDROID_SDK_ROOT', $sdk, 'User')

Write-Host "Done. ANDROID_HOME=$sdk"
Write-Host "Open a NEW terminal (or restart Cursor) so PATH picks up user env, then: .\scripts\start-android-emulator.ps1"
