<#
.SYNOPSIS
    Sao luu tu dong CSDL + kho tep rieng (Excel goc, anh bang chung) + .env cho Website Giai trinh Ca.
    TUYET DOI DOC LAP - khong dong cham IC Checklist, eContract hay bat ky CSDL nao khac.
.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts\backup-system.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts\backup-system.ps1 -OffsiteDir "\\NAS\Backups\giaitrinh" -RetentionDays 30
#>
param(
    [string]$ProjectRoot = "",
    [string]$BackupRoot = "",
    [string]$OffsiteDir = "",
    [int]$RetentionDays = 30
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($ProjectRoot)) {
    $ProjectRoot = Split-Path -Parent $PSScriptRoot
}
if ([string]::IsNullOrWhiteSpace($BackupRoot)) {
    $BackupRoot = Join-Path $ProjectRoot 'backups'
}

$envFile = Join-Path $ProjectRoot '.env'
if (-not (Test-Path $envFile)) {
    throw "Khong tim thay file .env tai $envFile"
}

# Doc cau hinh tu .env (khong ghi log mat khau)
$envMap = @{}
foreach ($line in Get-Content $envFile -Encoding UTF8) {
    $trimmed = $line.Trim()
    if ($trimmed -eq '' -or $trimmed.StartsWith('#')) { continue }
    $idx = $trimmed.IndexOf('=')
    if ($idx -gt 0) {
        $k = $trimmed.Substring(0, $idx).Trim()
        $v = $trimmed.Substring($idx + 1).Trim().Trim('"').Trim("'")
        $envMap[$k] = $v
    }
}

$timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$packName = "giaitrinh_$timestamp"
$packDir = Join-Path $BackupRoot $packName
New-Item -ItemType Directory -Path $packDir -Force | Out-Null

$logFile = Join-Path $packDir 'backup.log'
function Write-Log([string]$msg) {
    $line = "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] $msg"
    Write-Host $line
    Add-Content -Path $logFile -Value $line -Encoding UTF8
}

Write-Log "=== BAT DAU SAO LUU HE THONG GIAI TRINH CA ==="
Write-Log "Thu muc du an: $ProjectRoot"
Write-Log "Goi sao luu: $packDir"

# 1. Sao luu CSDL (chi duy nhat DB cua du an nay)
$dbConn = if ($envMap.ContainsKey('DB_CONNECTION')) { $envMap['DB_CONNECTION'].ToLower() } else { 'sqlite' }
$dbBackupFile = ""

if ($dbConn -eq 'mysql' -or $dbConn -eq 'mariadb') {
    $dbHost = if ($envMap['DB_HOST']) { $envMap['DB_HOST'] } else { '127.0.0.1' }
    $dbPort = if ($envMap['DB_PORT']) { $envMap['DB_PORT'] } else { '3306' }
    $dbName = $envMap['DB_DATABASE']
    $dbUser = $envMap['DB_USERNAME']
    $dbPass = $envMap['DB_PASSWORD']

    if ([string]::IsNullOrWhiteSpace($dbName)) {
        throw "DB_DATABASE trong trong .env"
    }

    $mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe'
    if (-not (Test-Path $mysqldump)) {
        $cmd = Get-Command mysqldump.exe -ErrorAction SilentlyContinue
        if ($cmd) { $mysqldump = $cmd.Source } else { throw "Khong tim thay mysqldump.exe" }
    }

    $dbBackupFile = Join-Path $packDir "database_${dbName}.sql"
    Write-Log "Dang dump MySQL/MariaDB database '$dbName' bang $mysqldump ..."

    $argsList = @(
        "--host=$dbHost",
        "--port=$dbPort",
        "--user=$dbUser",
        "--single-transaction",
        "--routines",
        "--triggers",
        "--default-character-set=utf8mb4",
        "--result-file=$dbBackupFile",
        $dbName
    )
    $prevPwd = $env:MYSQL_PWD
    try {
        $env:MYSQL_PWD = $dbPass
        $proc = Start-Process -FilePath $mysqldump -ArgumentList $argsList -NoNewWindow -Wait -PassThru
        if ($proc.ExitCode -ne 0) {
            throw "mysqldump tra ve ma loi $($proc.ExitCode)"
        }
    } finally {
        $env:MYSQL_PWD = $prevPwd
    }
    Write-Log "Dump MySQL/MariaDB thanh cong: $(Split-Path -Leaf $dbBackupFile) ($([math]::Round((Get-Item $dbBackupFile).Length / 1KB, 1)) KB)"
} elseif ($dbConn -eq 'sqlite') {
    $sqlitePath = if ($envMap.ContainsKey('DB_DATABASE') -and -not [string]::IsNullOrWhiteSpace($envMap['DB_DATABASE'])) {
        $envMap['DB_DATABASE']
    } else {
        Join-Path $ProjectRoot 'database\database.sqlite'
    }
    if (-not [System.IO.Path]::IsPathRooted($sqlitePath)) {
        $sqlitePath = Join-Path $ProjectRoot $sqlitePath
    }
    if (-not (Test-Path $sqlitePath)) {
        throw "Khong tim thay file SQLite tai $sqlitePath"
    }
    $dbBackupFile = Join-Path $packDir 'database.sqlite'
    Copy-Item -Path $sqlitePath -Destination $dbBackupFile -Force
    Write-Log "Sao luu SQLite thanh cong: database.sqlite ($([math]::Round((Get-Item $dbBackupFile).Length / 1KB, 1)) KB)"
} else {
    throw "DB_CONNECTION '$dbConn' chua duoc ho tro boi script sao luu."
}

# 2. Sao luu file cau hinh .env
$envBackup = Join-Path $packDir 'env.backup'
Copy-Item -Path $envFile -Destination $envBackup -Force
Write-Log "Da sao luu .env -> env.backup"

# 3. Nen kho tep rieng storage\app\private (Excel goc, anh bang chung, Excel da xuat)
$privateDir = Join-Path $ProjectRoot 'storage\app\private'
$storageZip = Join-Path $packDir 'storage_private.zip'
if (Test-Path $privateDir) {
    $items = Get-ChildItem -Path $privateDir -Force -ErrorAction SilentlyContinue
    if ($items -and $items.Count -gt 0) {
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        [System.IO.Compression.ZipFile]::CreateFromDirectory($privateDir, $storageZip, [System.IO.Compression.CompressionLevel]::Optimal, $false)
        Write-Log "Da nen storage\app\private -> storage_private.zip ($([math]::Round((Get-Item $storageZip).Length / 1KB, 1)) KB)"
    } else {
        Write-Log "Thu muc storage\app\private dang rong, bo qua nen."
    }
} else {
    Write-Log "Khong ton tai storage\app\private, bo qua nen."
}

# 4. Tao file checksum SHA-256 de kiem chung toan ven khi khoi phuc
$checksumFile = Join-Path $packDir 'SHA256SUMS.txt'
$hashLines = @()
foreach ($f in @($dbBackupFile, $envBackup, $storageZip)) {
    if ($f -and (Test-Path $f)) {
        $h = (Get-FileHash -Path $f -Algorithm SHA256).Hash
        $hashLines += "$h  $(Split-Path -Leaf $f)"
    }
}
Set-Content -Path $checksumFile -Value $hashLines -Encoding UTF8
Write-Log "Da tao SHA256SUMS.txt ($($hashLines.Count) tep)"

# 5. Dong bo ban sao ngoai may chu (NAS / o roi) neu duoc cau hinh
if (-not [string]::IsNullOrWhiteSpace($OffsiteDir)) {
    if (Test-Path $OffsiteDir) {
        $offsiteDest = Join-Path $OffsiteDir $packName
        Copy-Item -Path $packDir -Destination $offsiteDest -Recurse -Force
        Write-Log "Da dong bo ban sao ngoai may chu -> $offsiteDest"
    } else {
        Write-Log "CANH BAO: Thu muc OffsiteDir '$OffsiteDir' khong truy cap duoc!"
    }
}

# 6. Xoay vong xoa ban sao luu cu hon RetentionDays
if ($RetentionDays -gt 0) {
    $cutoff = (Get-Date).AddDays(-$RetentionDays)
    $oldPacks = Get-ChildItem -Path $BackupRoot -Directory -Filter 'giaitrinh_*' | Where-Object { $_.LastWriteTime -lt $cutoff }
    foreach ($old in $oldPacks) {
        Remove-Item -Path $old.FullName -Recurse -Force
        Write-Log "Da xoa ban sao luu cu qua $RetentionDays ngay: $($old.Name)"
    }
}

Write-Log "=== HOAN TAT SAO LUU THANH CONG: $packName ==="
exit 0
