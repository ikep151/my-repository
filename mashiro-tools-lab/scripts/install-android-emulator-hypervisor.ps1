#Requires -Version 5.1
#Requires -RunAsAdministrator
<#
.SYNOPSIS
  Installs Google "Android Emulator Hypervisor Driver" (AEHD) on Windows.
  Hyper-V が無い / WHPX だけでは足りないとき、qemu が立ち上がらない原因の典型を直す。

  Right-click PowerShell -> Run as administrator, then:
    cd "...\mashiro-tools-lab"
    powershell -ExecutionPolicy Bypass -File .\scripts\install-android-emulator-hypervisor.ps1

  If sdk package missing, run install-android-sdk.ps1 first (normal user is OK).
#>
$ErrorActionPreference = 'Stop'

$sdk = if ($env:ANDROID_HOME -and (Test-Path $env:ANDROID_HOME)) { $env:ANDROID_HOME } else { Join-Path $env:LOCALAPPDATA 'Android\Sdk' }
$bat = Join-Path $sdk 'extras\google\Android_Emulator_Hypervisor_Driver\silent_install.bat'
if (-not (Test-Path $bat)) {
    Write-Error "Driver package not found: $bat`nInstall with sdkmanager (see install-android-sdk.ps1) or Android Studio SDK Tools."
    exit 1
}

Write-Host "Installing AEHD from:`n  $bat"
Push-Location (Split-Path $bat)
try {
    & .\silent_install.bat
    if ($LASTEXITCODE -ne 0 -and $LASTEXITCODE -ne $null) {
        Write-Warning "silent_install.bat exit code: $LASTEXITCODE"
    }
}
finally {
    Pop-Location
}

Write-Host ""
Write-Host "Reboot Windows, then run start-android-emulator.ps1 again."
Write-Host "Optional: Settings -> Turn Windows features on -> enable Windows Hypervisor Platform + Virtual Machine Platform, then reboot."
