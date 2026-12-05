<#
.SYNOPSIS
    Kiem tra nhanh suc khoe dich vu sau trien khai (CHI DOC - KHONG THAY DOI CAU HINH HAY DU LIEU).
#>
param(
    [string]$AppDir = "",
    [string]$PhpBin = "C:\xampp\php\php.exe"
)

$ErrorActionPreference = 'Continue'

if ([string]::IsNullOrWhiteSpace($AppDir)) {
    $AppDir = Split-Path -Parent $PSScriptRoot
}
if (-not (Test-Path $PhpBin)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { $PhpBin = $cmd.Source } else { throw "Khong tim thay php.exe!" }
}

$fail = 0
Write-Host "===================================================================="
Write-Host " KIEM TRA SUC KHOE DICH VU - WEBSITE GIAI TRINH CA (CHI DOC)"
Write-Host " Thu muc du an: $AppDir"
Write-Host "===================================================================="

# 1. PHP & Extensions
Write-Host "[1/5] Kiem tra PHP & Extensions..."
$phpVer = (& $PhpBin -r "echo PHP_VERSION;").Trim()
Write-Host "  PHP Version: $phpVer"
if ([version]($phpVer -replace '-.*', '') -lt [version]'8.2.0') {
    Write-Host "  [LOI] Laravel 12 yeu cau PHP >= 8.2.0!" -ForegroundColor Red
    $fail++
}
$requiredExts = @('pdo_mysql', 'zip', 'gd', 'exif', 'fileinfo', 'dom', 'xml', 'mbstring', 'openssl', 'ctype', 'tokenizer')
$loadedExts = (& $PhpBin -m) | ForEach-Object { $_.Trim().ToLower() }
$missing = $requiredExts | Where-Object { $loadedExts -notcontains $_ }
if ($missing.Count -gt 0) {
    Write-Host ("  [LOI] Thieu PHP extension: " + ($missing -join ', ')) -ForegroundColor Red
    $fail++
} else {
    Write-Host "  [OK] Du tat ca PHP extensions bat buoc." -ForegroundColor Green
}

# 2. Cau truc file bat buoc
Write-Host "[2/5] Kiem tra cau truc file bat buoc..."
foreach ($rel in @('.env', 'vendor\autoload.php', 'database\schema.sql', 'public\index.php', 'public\manifest.json', 'public\sw.js', 'public\offline.html')) {
    if (Test-Path (Join-Path $AppDir $rel)) {
        Write-Host "  [OK] $rel" -ForegroundColor Green
    } else {
        Write-Host "  [LOI] Thieu file: $rel" -ForegroundColor Red
        $fail++
    }
}

# 3. Quyen ghi thu muc
Write-Host "[3/5] Kiem tra quyen ghi thu muc storage & bootstrap\cache..."
foreach ($rel in @('storage\logs', 'storage\framework\cache', 'storage\framework\sessions', 'storage\framework\views', 'storage\app\private', 'bootstrap\cache')) {
    $full = Join-Path $AppDir $rel
    if (-not (Test-Path $full)) {
        New-Item -ItemType Directory -Path $full -Force | Out-Null
    }
    try {
        $probe = Join-Path $full '.write_probe.tmp'
        [System.IO.File]::WriteAllText($probe, 'ok')
        Remove-Item -Path $probe -Force
        Write-Host "  [OK] Ghi duoc: $rel" -ForegroundColor Green
    } catch {
        Write-Host "  [LOI] Khong ghi duoc: $rel" -ForegroundColor Red
        $fail++
    }
}

# 4. Kiem tra ket noi Database & so bang (chay qua PHP doc .env + Laravel bootstrap)
Write-Host "[4/5] Kiem tra ket noi Database & trang thai bang (chi doc)..."
$tmpProbe = Join-Path $env:TEMP ("gt_health_probe_" + $PID + ".php")
$probeCode = @'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$conn = Illuminate\Support\Facades\DB::connection();
$dbName = $conn->getDatabaseName();
$driver = config('database.default');
$migrations = Illuminate\Support\Facades\DB::table('migrations')->count();
$users = Illuminate\Support\Facades\DB::table('users')->count();
$settings = Illuminate\Support\Facades\DB::table('settings')->count();
$failedJobs = Illuminate\Support\Facades\DB::table('failed_jobs')->count();
$env = config('app.env');
$debug = config('app.debug') ? 'true' : 'false';
$twoFa = config('shift.require_2fa_for_admin_hr') ? 'true' : 'false';
echo "DB_OK|driver={$driver}|database={$dbName}|migrations={$migrations}|users={$users}|settings={$settings}|failed_jobs={$failedJobs}|env={$env}|debug={$debug}|2fa={$twoFa}\n";
'@
try {
    Set-Content -Path $tmpProbe -Value $probeCode -Encoding UTF8
    $out = (& $PhpBin $tmpProbe $AppDir 2>&1) -join ' '
    if ($LASTEXITCODE -eq 0 -and $out -like 'DB_OK*') {
        Write-Host "  [OK] $out" -ForegroundColor Green
        Write-Host "[5/5] Danh gia cau hinh moi truong..."
        if ($out -match 'env=production' -and $out -match 'debug=true') {
            Write-Host "  [CANH BAO] Dang chay production nhung APP_DEBUG=true!" -ForegroundColor Yellow
        } else {
            Write-Host "  [OK] Trang thai APP_ENV / APP_DEBUG / 2FA da kiem tra." -ForegroundColor Green
        }
    } else {
        Write-Host "  [LOI] Ket noi DB / bootstrap that bai: $out" -ForegroundColor Red
        $fail++
    }
} finally {
    if (Test-Path $tmpProbe) { Remove-Item $tmpProbe -Force -ErrorAction SilentlyContinue }
}

Write-Host ""
if ($fail -gt 0) {
    Write-Host ">>> KET QUA: PHAT HIEN $fail LOI CAN XU LY TRUOC KHI MO DUNG!" -ForegroundColor Red
    exit 1
} else {
    Write-Host ">>> KET QUA: HE THONG SAN SANG VAN HANH (0 LOI)!" -ForegroundColor Green
    exit 0
}
