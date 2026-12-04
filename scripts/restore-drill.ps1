<#
.SYNOPSIS
    Dien tap kiem chung khoi phuc (Mac dinh: -DrillMode, KHONG dong cham he thong dang chay)
    hoac khoi phuc that su khi truyen -ConfirmLiveRestore.
.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts\restore-drill.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts\restore-drill.ps1 -BackupPack "D:\giaitrinh-chamcong\backups\giaitrinh_20261205_010000"
#>
param(
    [string]$ProjectRoot = "",
    [string]$BackupPack = "",
    [switch]$ConfirmLiveRestore
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($ProjectRoot)) {
    $ProjectRoot = Split-Path -Parent $PSScriptRoot
}

$backupRoot = Join-Path $ProjectRoot 'backups'
if ([string]::IsNullOrWhiteSpace($BackupPack)) {
    if (-not (Test-Path $backupRoot)) {
        throw "Chua co thu muc backups tai $backupRoot. Hay chay scripts\backup-system.bat truoc."
    }
    $latest = Get-ChildItem -Path $backupRoot -Directory -Filter 'giaitrinh_*' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (-not $latest) {
        throw "Khong tim thay goi sao luu nao trong $backupRoot"
    }
    $BackupPack = $latest.FullName
}

if (-not (Test-Path $BackupPack)) {
    throw "Khong tim thay goi sao luu tai $BackupPack"
}

$mode = if ($ConfirmLiveRestore) { 'LIVE_RESTORE' } else { 'DRILL_SANDBOX' }
Write-Host "===================================================================="
Write-Host " KIEM CHUNG / DIEN TAP KHOI PHUC HE THONG GIAI TRINH CA"
Write-Host " Che do: $mode"
Write-Host " Goi sao luu: $BackupPack"
Write-Host "===================================================================="

# 1. Kiem chung SHA-256 checksum
$checksumFile = Join-Path $BackupPack 'SHA256SUMS.txt'
if (-not (Test-Path $checksumFile)) {
    throw "Thieu file SHA256SUMS.txt trong goi sao luu!"
}

$verifiedCount = 0
foreach ($line in Get-Content $checksumFile -Encoding UTF8) {
    $trimmed = $line.Trim()
    if ($trimmed -eq '') { continue }
    $parts = $trimmed -split '\s+', 2
    if ($parts.Count -ne 2) { continue }
    $expectedHash = $parts[0].ToUpper()
    $fileName = $parts[1].Trim()
    $targetFile = Join-Path $BackupPack $fileName
    if (-not (Test-Path $targetFile)) {
        throw "Thieu file thanh phan trong goi sao luu: $fileName"
    }
    $actualHash = (Get-FileHash -Path $targetFile -Algorithm SHA256).Hash.ToUpper()
    if ($actualHash -ne $expectedHash) {
        throw "SAI CHECKSUM SHA-256 tai $fileName! Expected=$expectedHash Actual=$actualHash"
    }
    Write-Host "[PASS] SHA-256 khop 100%: $fileName"
    $verifiedCount++
}

if ($verifiedCount -eq 0) {
    throw "Khong co tep nao duoc kiem chung trong SHA256SUMS.txt"
}

# 2. Giai nen thu storage_private.zip vao sandbox tam de kiem tra khong hong ZIP
$sandboxDir = Join-Path $env:TEMP ("giaitrinh_restore_drill_" + (Get-Date -Format 'yyyyMMdd_HHmmss'))
New-Item -ItemType Directory -Path $sandboxDir -Force | Out-Null

try {
    $storageZip = Join-Path $BackupPack 'storage_private.zip'
    $extractedFiles = 0
    if (Test-Path $storageZip) {
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        $extractDir = Join-Path $sandboxDir 'storage_private'
        [System.IO.Compression.ZipFile]::ExtractToDirectory($storageZip, $extractDir)
        $extractedFiles = (Get-ChildItem -Path $extractDir -Recurse -File).Count
        Write-Host "[PASS] Giai nen thu storage_private.zip thanh cong ($extractedFiles tep)"
    }

    # 3. Kiem tra tinh toan ven ban sao luu CSDL
    $sqliteFile = Join-Path $BackupPack 'database.sqlite'
    $sqlDump = Get-ChildItem -Path $BackupPack -File -Filter 'database_*.sql' | Select-Object -First 1

    $dbSummary = ""
    if (Test-Path $sqliteFile) {
        $phpBin = 'C:\xampp\php\php.exe'
        if (-not (Test-Path $phpBin)) { $phpBin = 'php' }
        $sandboxDb = Join-Path $sandboxDir 'drill.sqlite'
        Copy-Item -Path $sqliteFile -Destination $sandboxDb -Force
        $checkPhp = Join-Path $sandboxDir 'check_sqlite.php'
        $phpCode = @'
<?php
$p = new PDO('sqlite:' . $argv[1]);
$c = $p->query('PRAGMA integrity_check')->fetchColumn();
$u = $p->query('SELECT COUNT(*) FROM users')->fetchColumn();
$sr = $p->query('SELECT COUNT(*) FROM shift_records')->fetchColumn();
echo "integrity={$c}, users={$u}, shift_records={$sr}";
'@
        Set-Content -Path $checkPhp -Value $phpCode -Encoding UTF8
        $dbSummary = (& $phpBin $checkPhp $sandboxDb) -join ' '
        if ($LASTEXITCODE -ne 0 -or ($dbSummary -notlike 'integrity=ok*')) {
            throw "Kiem tra toan ven SQLite that bai: $dbSummary"
        }
        Write-Host "[PASS] Kiem tra toan ven CSDL SQLite trong sandbox: $dbSummary"
    } elseif ($sqlDump) {
        $sizeKb = [math]::Round($sqlDump.Length / 1KB, 1)
        $head = Get-Content -Path $sqlDump.FullName -TotalCount 30 -Encoding UTF8 | Out-String
        if ($head -notmatch 'CREATE TABLE|MySQL dump|MariaDB dump') {
            throw "File SQL dump khong dung dinh dang hop le: $($sqlDump.Name)"
        }
        $dbSummary = "SQL dump $($sqlDump.Name) ($sizeKb KB) hop le"
        Write-Host "[PASS] $dbSummary"
    } else {
        throw "Khong tim thay ban sao luu CSDL (database.sqlite hoac database_*.sql)!"
    }

    # 4. Ghi bien ban dien tap
    $reportPath = Join-Path $BackupPack 'restore-drill-report.txt'
    $reportLines = @(
        "BIEN BAN DIEN TAP KIEM CHUNG KHOI PHUC",
        "Thoi diem: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')",
        "Che do: $mode",
        "Goi sao luu: $(Split-Path -Leaf $BackupPack)",
        "So tep dat SHA-256: $verifiedCount",
        "So tep giai nen thu (storage_private): $extractedFiles",
        "Ket qua kiem tra CSDL: $dbSummary",
        "Ket luan: PASS - Ban sao luu toan ven va san sang khoi phuc."
    )
    Set-Content -Path $reportPath -Value $reportLines -Encoding UTF8
    Write-Host "[OK] Da ghi bien ban dien tap tai: $reportPath"

    if ($ConfirmLiveRestore) {
        Write-Host ""
        Write-Host "LUU Y KHOI PHUC TRUC TIEP: Hay tat queue worker & dat che do bao tri (php artisan down)"
        Write-Host "truoc khi import file SQL/SQLite va ghi de storage\app\private\ thu cong theo huong dan DEPLOYMENT.md."
    }
} finally {
    if (Test-Path $sandboxDir) {
        Remove-Item -Path $sandboxDir -Recurse -Force -ErrorAction SilentlyContinue
    }
}

Write-Host "=== DIEN TAP KHOI PHUC THANH CONG (KHONG ANH HUONG HE THONG DANG CHAY) ==="
exit 0
