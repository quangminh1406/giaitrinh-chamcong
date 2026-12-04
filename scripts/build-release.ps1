<#
.SYNOPSIS
    Dong goi phien ban sach releases/vX.Y.Z/ de copy len Windows Server 2016 + XAMPP.
.DESCRIPTION
    Khong bao gom .git, .env thuc te, node_modules, tests, .tools, poc, file log/cache/sqlite tam.
    Bao gom day du source code, vendor (production), public/vendor (Bootstrap local), migrations,
    .htaccess bao ve, .env.example va huong dan cai dat/rollback.
.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\scripts\build-release.ps1 -Version "v0.1.0"
#>
param(
    [Parameter(Mandatory = $true)]
    [string]$Version
)

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
$releaseDir = Join-Path $root "releases\$Version"
$appOut = Join-Path $releaseDir "giaitrinh-chamcong"
$opsOut = Join-Path $releaseDir "giaitrinh-ops"

if (Test-Path $releaseDir) {
    Remove-Item -Recurse -Force $releaseDir
}
New-Item -ItemType Directory -Force -Path $appOut, $opsOut | Out-Null

$copyDirs = @("app", "bootstrap", "config", "database", "public", "resources", "routes", "vendor")
foreach ($d in $copyDirs) {
    $src = Join-Path $root $d
    if (Test-Path $src) {
        Copy-Item -Recurse -Force $src (Join-Path $appOut $d)
    }
}

$copyFiles = @("artisan", "composer.json", "composer.lock", ".env.example", ".htaccess", "DEPLOY_FULL.bat", "DEPLOY_UPDATE.bat")
foreach ($f in $copyFiles) {
    $src = Join-Path $root $f
    if (Test-Path $src) {
        Copy-Item -Force $src (Join-Path $appOut $f)
    }
}

# Tao khung storage rong sach (khong copy du lieu dev/log/sqlite)
$storageDirs = @(
    "storage\app\private\excel_originals",
    "storage\app\private\excel_exports",
    "storage\app\private\evidence",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\testing",
    "storage\framework\views",
    "storage\logs"
)
foreach ($sd in $storageDirs) {
    New-Item -ItemType Directory -Force -Path (Join-Path $appOut $sd) | Out-Null
}
if (Test-Path (Join-Path $root "storage\app\private\.htaccess")) {
    Copy-Item -Force (Join-Path $root "storage\app\private\.htaccess") (Join-Path $appOut "storage\app\private\.htaccess")
}
if (Test-Path (Join-Path $appOut "database\database.sqlite")) {
    Remove-Item -Force (Join-Path $appOut "database\database.sqlite")
}
# Xoa cache bootstrap/cache/*.php de server tu generate sach
Get-ChildItem (Join-Path $appOut "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force

# Copy Windows ops scripts (dat ngoai htdocs: C:\xampp\giaitrinh-ops\scripts)
if (Test-Path (Join-Path $root "scripts\windows-ops")) {
    Copy-Item -Recurse -Force (Join-Path $root "scripts\windows-ops") (Join-Path $opsOut "scripts")
}
New-Item -ItemType Directory -Force -Path (Join-Path $opsOut "backups\db"), (Join-Path $opsOut "backups\files"), (Join-Path $opsOut "backups\releases_prev") | Out-Null

Write-Host "Da tao goi release sach tai: $releaseDir" -ForegroundColor Green
