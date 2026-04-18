# Inno Setup: packages PyInstaller onedir from dist\ (folder with _internal + .exe).
# Skips folder named AI_Photo_Editor_v4 (legacy test build).
# App build: pyinstaller AI_Photo_Editor_v4.spec
# Output: dist-installer\AI_Mashiro_Remover_Beta_Setup.exe

$ErrorActionPreference = "Stop"
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$projRoot = Split-Path -Parent $here
$dist = [System.IO.Path]::Combine($projRoot, "dist")

if (-not [System.IO.Directory]::Exists($dist)) {
    Write-Error "Missing dist folder. Run pyinstaller from project root first."
}

$bestExe = $null
$bestTime = [DateTime]::MinValue
$bestRoot = $null

foreach ($dir in [System.IO.Directory]::GetDirectories($dist)) {
    $base = [System.IO.Path]::GetFileName($dir)
    if ($base -eq "AI_Photo_Editor_v4") { continue }
    $internal = [System.IO.Path]::Combine($dir, "_internal")
    if (-not [System.IO.Directory]::Exists($internal)) { continue }
    foreach ($exe in [System.IO.Directory]::GetFiles($dir, "*.exe")) {
        $t = [System.IO.File]::GetLastWriteTimeUtc($exe)
        if ($t -gt $bestTime) {
            $bestTime = $t
            $bestExe = $exe
            $bestRoot = $dir
        }
    }
}

if (-not $bestExe) {
    Write-Error "No release onedir under dist (need a folder with _internal and .exe, other than AI_Photo_Editor_v4)."
}

$buildDirName = [System.IO.Path]::GetFileName($bestRoot)
$exeName = [System.IO.Path]::GetFileName($bestExe)

$isccCandidates = @(
    Join-Path $env:LOCALAPPDATA "Programs\Inno Setup 6\ISCC.exe"
    Join-Path ${env:ProgramFiles(x86)} "Inno Setup 6\ISCC.exe"
    Join-Path $env:ProgramFiles "Inno Setup 6\ISCC.exe"
)
$iscc = $isccCandidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
if (-not $iscc) {
    Write-Error "ISCC.exe not found. Install Inno Setup 6 (e.g. winget install JRSoftware.InnoSetup)."
}

$iss = Join-Path $here "AI_Mashiro_Remover_Beta.iss"
Write-Host "ISCC: $iscc"
Write-Host "ISS:  $iss"
Write-Host "Pack: $buildDirName / $exeName"

$argBuild = "/DMyAppBuildDir=" + $buildDirName
$argExe = "/DMyAppExeName=" + $exeName
& $iscc $argBuild $argExe $iss
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host ("Output: " + (Join-Path $projRoot "dist-installer"))
