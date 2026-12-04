<#
.SYNOPSIS
    Script kiem tra moi truong may chu Windows Server 2016 + XAMPP (CHI DOC - KHONG THAY DOI CAU HINH).
.DESCRIPTION
    Thu thap thong tin he dieu hanh, XAMPP, Apache, PHP, PHP Extensions, MySQL/MariaDB,
    cong dang lang nghe va cau truc thu muc web hien tai de danh gia tuong thich cho du an
    Website Quan ly va Giai trinh Ca lam viec.
    Khong doc mat khau, khong sua file cau hinh, khong khoi dong lai bat ky dich vu nao.
.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\check-server-env.ps1
#>

param(
    [string]$XamppPath = "",
    [string]$OutputFile = ".\server-env-report.txt"
)

$ErrorActionPreference = "SilentlyContinue"
$report = New-Object System.Collections.Generic.List[string]

function Add-Line([string]$text = "") {
    $report.Add($text)
    Write-Host $text
}

function Add-Section([string]$title) {
    Add-Line ""
    Add-Line "======================================================================"
    Add-Line " $title"
    Add-Line "======================================================================"
}

Add-Line "BAO CAO KIEM TRA MOI TRUONG MAY CHU (READ-ONLY)"
Add-Line "Thoi gian chay : $(Get-Date -Format 'dd/MM/yyyy HH:mm:ss')"
Add-Line "Ten may chu    : $env:COMPUTERNAME"

# 1. He dieu hanh & Phan cung
Add-Section "1. HE DIEU HANH & PHAN CUNG"
$os = Get-CimInstance Win32_OperatingSystem
$cpu = Get-CimInstance Win32_Processor | Select-Object -First 1
Add-Line "OS             : $($os.Caption) ($($os.Version), Build $($os.BuildNumber))"
Add-Line "Architecture   : $($os.OSArchitecture)"
Add-Line "CPU            : $($cpu.Name) ($($cpu.NumberOfCores) cores / $($cpu.NumberOfLogicalProcessors) logical)"
$ramGB = [math]::Round($os.TotalVisibleMemorySize / 1MB, 2)
$freeRamGB = [math]::Round($os.FreePhysicalMemory / 1MB, 2)
Add-Line "RAM            : $ramGB GB (Con trong: $freeRamGB GB)"
Add-Line ""
Add-Line "O dia:"
Get-CimInstance Win32_LogicalDisk -Filter "DriveType=3" | ForEach-Object {
    $sizeGB = [math]::Round($_.Size / 1GB, 2)
    $freeGB = [math]::Round($_.FreeSpace / 1GB, 2)
    Add-Line ("  - {0} Tong: {1} GB | Con trong: {2} GB" -f $_.DeviceID, $sizeGB, $freeGB)
}

# 2. Tim thu muc XAMPP
Add-Section "2. PHAT HIEN XAMPP"
if ([string]::IsNullOrWhiteSpace($XamppPath)) {
    $candidates = @("C:\xampp", "D:\xampp", "E:\xampp", "C:\xampp8", "D:\xampp8")
    foreach ($c in $candidates) {
        if (Test-Path (Join-Path $c "php\php.exe")) {
            $XamppPath = $c
            break
        }
    }
}

if ([string]::IsNullOrWhiteSpace($XamppPath) -or -not (Test-Path $XamppPath)) {
    Add-Line "[CANH BAO] Khong tu dong tim thay XAMPP tai C:\xampp, D:\xampp, E:\xampp."
    Add-Line "Vui long chay lai voi tham so: -XamppPath 'Duong_dan_XAMPP_cua_ban'"
} else {
    Add-Line "Thu muc XAMPP  : $XamppPath"
    $readmeFile = Join-Path $XamppPath "readme_en.txt"
    if (Test-Path $readmeFile) {
        $xamppHeader = Get-Content $readmeFile -TotalCount 10 | Where-Object { $_ -match "XAMPP|Version|PHP|Apache|MariaDB" }
        Add-Line "Thong tin readme_en.txt:"
        foreach ($l in $xamppHeader) { Add-Line "  $l" }
    }
}

# 3. PHP Version & Extensions
Add-Section "3. PHP VERSION, CAU HINH & EXTENSIONS"
$phpExe = $null
if ($XamppPath -and (Test-Path (Join-Path $XamppPath "php\php.exe"))) {
    $phpExe = Join-Path $XamppPath "php\php.exe"
} else {
    $cmdPhp = Get-Command php -ErrorAction SilentlyContinue
    if ($cmdPhp) { $phpExe = $cmdPhp.Source }
}

if ($phpExe) {
    Add-Line "PHP Binary     : $phpExe"
    $phpVer = & $phpExe -v 2>&1
    foreach ($l in $phpVer) { Add-Line "  $l" }

    Add-Line ""
    Add-Line "File php.ini dang dung:"
    $phpIni = & $phpExe --ini 2>&1
    foreach ($l in $phpIni) { Add-Line "  $l" }

    Add-Line ""
    Add-Line "Thong so php.ini quan trong:"
    $iniChecks = @(
        "memory_limit",
        "upload_max_filesize",
        "post_max_size",
        "max_execution_time",
        "max_input_time",
        "max_file_uploads",
        "date.timezone",
        "opcache.enable"
    )
    foreach ($key in $iniChecks) {
        $val = & $phpExe -r "echo ini_get('$key');" 2>&1
        Add-Line ("  - {0,-24} = {1}" -f $key, $val)
    }

    Add-Line ""
    Add-Line "Kiem tra PHP Extensions bat buoc cho du an:"
    $loadedMods = (& $phpExe -m 2>&1) | ForEach-Object { $_.Trim().ToLower() }
    $requiredExts = @(
        "bcmath", "ctype", "curl", "dom", "exif", "fileinfo",
        "gd", "intl", "json", "mbstring", "openssl", "pdo",
        "pdo_mysql", "simplexml", "tokenizer", "xml", "xmlreader",
        "xmlwriter", "zip", "zlib"
    )
    $missingExts = @()
    foreach ($ext in $requiredExts) {
        if ($loadedMods -contains $ext) {
            Add-Line ("  [OK]      {0}" -f $ext)
        } else {
            Add-Line ("  [THIEU]   {0}" -f $ext)
            $missingExts += $ext
        }
    }
    if ($loadedMods -contains "imagick") {
        Add-Line "  [BONUS]   imagick (co san)"
    }
    if ($loadedMods -contains "zend opcache") {
        Add-Line "  [OK]      Zend OPcache"
    } else {
        Add-Line "  [LUU Y]   Zend OPcache chua bat"
    }
    if ($missingExts.Count -gt 0) {
        Add-Line ""
        Add-Line "Tong so extension thieu: $($missingExts.Count) ($($missingExts -join ', '))"
    } else {
        Add-Line ""
        Add-Line "Tat ca PHP extensions bat buoc deu da co san."
    }
} else {
    Add-Line "[LOI] Khong tim thay php.exe."
}

# 4. Apache
Add-Section "4. APACHE & VIRTUALHOST"
$httpdExe = $null
if ($XamppPath -and (Test-Path (Join-Path $XamppPath "apache\bin\httpd.exe"))) {
    $httpdExe = Join-Path $XamppPath "apache\bin\httpd.exe"
}
if ($httpdExe) {
    Add-Line "Apache Binary  : $httpdExe"
    $httpdVer = & $httpdExe -v 2>&1
    foreach ($l in $httpdVer) { Add-Line "  $l" }

    Add-Line ""
    Add-Line "Cau hinh VirtualHost hien tai (httpd -S):"
    $vhosts = & $httpdExe -S 2>&1
    foreach ($l in $vhosts) { Add-Line "  $l" }

    Add-Line ""
    Add-Line "Cac module Apache quan trong (rewrite, ssl, headers, proxy):"
    $mods = & $httpdExe -M 2>&1 | Where-Object { $_ -match "rewrite|ssl|headers|proxy|php|fcgid" }
    foreach ($l in $mods) { Add-Line "  $l" }
} else {
    Add-Line "[CANH BAO] Khong tim thay httpd.exe trong XAMPP."
}

# 5. MySQL / MariaDB
Add-Section "5. MYSQL / MARIADB"
$mysqldExe = $null
if ($XamppPath -and (Test-Path (Join-Path $XamppPath "mysql\bin\mysqld.exe"))) {
    $mysqldExe = Join-Path $XamppPath "mysql\bin\mysqld.exe"
}
if ($mysqldExe) {
    Add-Line "MySQL Binary   : $mysqldExe"
    $mysqlVer = & $mysqldExe --version 2>&1
    foreach ($l in $mysqlVer) { Add-Line "  $l" }
} else {
    Add-Line "[CANH BAO] Khong tim thay mysqld.exe trong XAMPP."
}

# 6. Dich vu & Cong dang su dung
Add-Section "6. DICH VU WEB/DB & CONG DANG LANG NGHE"
Add-Line "Windows Services lien quan (Apache, MySQL, IIS/W3SVC, Nginx):"
Get-Service | Where-Object { $_.Name -match "apache|mysql|mariadb|w3svc|nginx|xampp|php" -or $_.DisplayName -match "apache|mysql|mariadb|iis|nginx" } | ForEach-Object {
    Add-Line ("  - {0,-25} | Status: {1,-10} | StartType: {2}" -f $_.Name, $_.Status, $_.StartType)
}

Add-Line ""
Add-Line "Cac cong TCP dang mo lien quan (80, 443, 3306, 8000-9000):"
$ports = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue |
    Where-Object { $_.LocalPort -in @(80, 443, 3306, 3307, 8080, 8081, 8088, 8443, 8000, 8888, 9000) } |
    Sort-Object LocalPort -Unique
foreach ($p in $ports) {
    $proc = Get-Process -Id $p.OwningProcess -ErrorAction SilentlyContinue
    $procName = if ($proc) { $proc.ProcessName } else { "PID:$($p.OwningProcess)" }
    Add-Line ("  - {0}:{1,-6} -> {2}" -f $p.LocalAddress, $p.LocalPort, $procName)
}

# 7. Cong cu ho tro (khong bat buoc tren production)
Add-Section "7. CONG CU HO TRO TREN MAY CHU (TUY CHON)"
foreach ($tool in @("composer", "node", "npm", "git", "nssm")) {
    $c = Get-Command $tool -ErrorAction SilentlyContinue
    if ($c) {
        Add-Line ("  - {0,-10}: CO ({1})" -f $tool, $c.Source)
    } else {
        Add-Line ("  - {0,-10}: Khong cai (khong bat buoc khi trien khai copy-source)" -f $tool)
    }
}

# 8. Cau truc thu muc web hien tai (chi muc 1 - khong doc noi dung file)
Add-Section "8. CAU TRUC THU MUC WEB HIEN TAI (CHI LIET KE TEN THU MUC CAP 1)"
if ($XamppPath) {
    $htdocs = Join-Path $XamppPath "htdocs"
    if (Test-Path $htdocs) {
        Add-Line "Thu muc trong $htdocs :"
        Get-ChildItem -Path $htdocs -Directory | ForEach-Object {
            Add-Line "  - $($_.Name)"
        }
    }
}

# 9. Kiem tra Task Scheduler (chi xem quyen hien tai)
Add-Section "9. QUYEN CHAY TASK SCHEDULER"
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
Add-Line "Dang chay voi quyen Administrator: $isAdmin"

# Luu bao cao
$resolvedOut = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($OutputFile)
$report | Out-File -FilePath $resolvedOut -Encoding UTF8
Write-Host ""
Write-Host ">>> Da luu bao cao tai: $resolvedOut" -ForegroundColor Green
Write-Host ">>> Vui long kiem tra lai noi dung bao cao (dam bao khong co thong tin nhay cam) roi gui lai cho doi phat trien." -ForegroundColor Cyan
