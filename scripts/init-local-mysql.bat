@echo off
chcp 65001 >nul
echo ======================================================================
echo  TAO DATABASE LOCAL TREN XAMPP MYSQL (giaitrinh_chamcong)
echo ======================================================================
echo Dam bao MySQL trong XAMPP Control Panel dang Running truoc khi chay.
echo.

C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS giaitrinh_chamcong CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if %ERRORLEVEL% NEQ 0 (
    echo [LOI] Khong ket noi duoc MySQL localhost:3306. Hay bat MySQL trong XAMPP Control Panel.
    pause
    exit /b 1
)
echo [OK] Da tao (hoac da ton tai) database giaitrinh_chamcong!
echo Neu muon doi tu SQLite sang MySQL tren may local, sua .env:
echo   DB_CONNECTION=mysql
echo   DB_HOST=127.0.0.1
echo   DB_PORT=3306
echo   DB_DATABASE=giaitrinh_chamcong
echo   DB_USERNAME=root
echo   DB_PASSWORD=
echo Sau do chay: C:\xampp\php\php.exe artisan migrate --seed
pause
