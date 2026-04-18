# theme-layout-preview.html 用（mashiro-tools-lab 直下でサーバ起動）
# ポートは 18765（8765 は複数起動で壊れやすいため避ける）
$port = 18765
$labRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $labRoot

$pids = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue |
    Select-Object -ExpandProperty OwningProcess -Unique
foreach ($procId in $pids) {
    Stop-Process -Id $procId -Force -ErrorAction SilentlyContinue
}

$url = "http://127.0.0.1:$port/theme-layout-preview.html"
Write-Host $url -ForegroundColor Cyan
py -3 -m http.server $port
