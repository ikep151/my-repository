#Requires -Version 5.1
<#
.SYNOPSIS
  Start an Android Virtual Device (AVD) for testing in Chrome (e.g. mashirotools.net).

  First-time: Install Android Studio, open Device Manager, create a device with a
  "Google Play" system image so Chrome / Play Store work.

.PARAMETER AvdName
  AVD name to launch. If omitted and only one AVD exists, that one is started.
  If multiple exist, lists names and exits (pass -AvdName).

.PARAMETER UseHostGpu
    If set, do not force SwiftShader (use host GPU). Default uses -gpu swiftshader_indirect
    for better success rate on Windows when WHPX / drivers are picky.

.PARAMETER LaunchAndroidStudio
    Only opens Android Studio (studio64.exe) and exits. Does not require SDK/AVD.

.EXAMPLE
    .\scripts\start-android-emulator.ps1
    .\scripts\start-android-emulator.ps1 -AvdName Pixel_8_API_35
    .\scripts\start-android-emulator.ps1 -AvdName mtl_pixel_api34 -UseHostGpu
    .\scripts\start-android-emulator.ps1 -LaunchAndroidStudio
#>
param(
    [Parameter(Mandatory = $false)]
    [string] $AvdName = '',
    [switch] $UseHostGpu,
    [switch] $LaunchAndroidStudio
)

$ErrorActionPreference = 'Stop'

if ($LaunchAndroidStudio) {
    $studioCandidates = @(
        (Join-Path $env:ProgramFiles 'Android\Android Studio\bin\studio64.exe')
        (Join-Path $env:LOCALAPPDATA 'Programs\Android Studio\bin\studio64.exe')
    )
    $pf86 = ${env:ProgramFiles(x86)}
    if ($pf86) {
        $studioCandidates += (Join-Path $pf86 'Android\android-studio\bin\studio64.exe')
    }

    $studioExe = $studioCandidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
    if (-not $studioExe) {
        Write-Error @"
Android Studio (studio64.exe) not found in usual install locations.

Install: winget install -e --id Google.AndroidStudio
Or: https://developer.android.com/studio
"@
        exit 1
    }

    Write-Host "Launching Android Studio: $studioExe"
    Start-Process -FilePath $studioExe
    exit 0
}

$sdkCandidates = @(
    $env:ANDROID_HOME
    $env:ANDROID_SDK_ROOT
    (Join-Path $env:LOCALAPPDATA 'Android\Sdk')
) | Where-Object { $_ -and (Test-Path $_) }

if (-not $sdkCandidates) {
    Write-Error @"
Android SDK not found.

1) Install Android Studio: https://developer.android.com/studio
2) Complete the setup wizard (installs SDK)
3) Optionally set ANDROID_HOME to:
   $($env:LOCALAPPDATA)\Android\Sdk
"@
    exit 1
}

$sdkRoot = $sdkCandidates[0]
$emulatorExe = Join-Path $sdkRoot 'emulator\emulator.exe'
if (-not (Test-Path $emulatorExe)) {
    Write-Error "emulator.exe not found: $emulatorExe`nInstall Android Emulator via Android Studio > SDK Manager."
    exit 1
}

$rawList = & $emulatorExe -list-avds 2>$null
$avds = @($rawList | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne '' })
if ($avds.Count -eq 0) {
    Write-Host @"
No AVDs yet.

Android Studio > Device Manager > Create Device
  Pick a phone profile, then a system image with the Google Play icon.
  Finish, then run this script again.
"@
    exit 1
}

$target = $AvdName
if (-not $target) {
    if ($avds.Count -eq 1) {
        $target = $avds[0]
        Write-Host "Single AVD found; launching: $target"
    }
    else {
        Write-Host ""
        Write-Host "*** No emulator was started (you have more than one AVD). ***" -ForegroundColor Yellow
        Write-Host "Multiple AVDs. Pick one and run with -AvdName:`n"
        $avds | ForEach-Object { Write-Host "  $_" }
        $first = $avds[0]
        Write-Host "`nExample: .\scripts\start-android-emulator.ps1 -AvdName $first"
        exit 2
    }
}
else {
    if ($avds -notcontains $target) {
        Write-Error "AVD '$target' not found. Use one of the names listed above."
        exit 1
    }
}

Write-Host "Starting emulator: $target"
Write-Host "EXE: $emulatorExe"
if ($UseHostGpu) {
    $emuArgs = @('-avd', $target, '-no-audio', '-no-boot-anim')
    Write-Host "Mode: host GPU (-UseHostGpu)."
}
else {
    $emuArgs = @('-avd', $target, '-no-audio', '-no-boot-anim', '-gpu', 'swiftshader_indirect')
    Write-Host "Mode: SwiftShader (default). If too slow, rerun with -UseHostGpu."
}
Write-Host "(First boot can take several minutes. Check the taskbar for a new window.)`n"

$p = Start-Process -FilePath $emulatorExe -ArgumentList $emuArgs -PassThru
Write-Host "Started process Id=$($p.Id) (launcher; qemu may appear a few seconds later)."

function Test-EmulatorChildRunning {
    $qemu = Get-Process | Where-Object { $_.ProcessName -like 'qemu-system*' }
    $emu = Get-Process -Name 'emulator' -ErrorAction SilentlyContinue
    return ($qemu -or $emu)
}

$seen = $false
for ($i = 0; $i -lt 20; $i++) {
    Start-Sleep -Seconds 2
    if (Test-EmulatorChildRunning) {
        $seen = $true
        Write-Host "Emulator/qemu process detected after $($i+1)*2 s."
        break
    }
}
if (-not $seen) {
    Write-Host ""
    Write-Host "*** WARNING: No emulator/qemu process seen after ~40s. ***" -ForegroundColor Yellow
    Write-Host "Diagnosis: run in PowerShell (any window):"
    Write-Host "  & '$emulatorExe' -accel-check"
    Write-Host "If it says hypervisor driver is not installed, run AS ADMINISTRATOR:"
    Write-Host "  powershell -ExecutionPolicy Bypass -File `"$PSScriptRoot\install-android-emulator-hypervisor.ps1`""
    Write-Host "Then reboot. Also try:"
    Write-Host "  1) Android Studio > Device Manager > Play (see error dialog)"
    Write-Host "  2) Windows features: Virtual Machine Platform + Windows Hypervisor Platform, reboot"
    Write-Host "  3) BIOS: Intel VT-x / AMD-V on"
    Write-Host "  4) Manual: & '$emulatorExe' -avd $target -no-audio -gpu swiftshader_indirect"
    Write-Host ""
}

$adb = Join-Path $sdkRoot 'platform-tools\adb.exe'
Write-Host @"
--- After boot ---
1) Unlock the emulator (swipe or drag lock icon)
2) Open Chrome (Play Store image: Chrome is preinstalled)
3) Optional URL script: .\scripts\open-mashirotools-emulator-chrome.ps1

--- Optional: DevTools from PC ---
  & "$adb" devices
  Chrome on PC: chrome://inspect

If stuck: Android Studio > Device Manager > (AVD menu) > Wipe Data
"@
