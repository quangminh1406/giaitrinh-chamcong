@echo off
setlocal
chcp 65001 >nul
for %%I in ("%~dp0..") do set "APP_DIR=%%~fI"
set "PHP_BIN=C:\xampp\php\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"

echo ====================================================================
echo  TOI UU CACHE PRODUCTION - WEBSITE GIAI TRINH CA LAM VIEC
echo  Thu muc du an: %APP_DIR%
echo ====================================================================
if not exist "%APP_DIR%\.env" (
    echo [LOI] Chua co file .env trong %APP_DIR%
    exit /b 1
)
if not exist "%APP_DIR%\vendor\autoload.php" (
    echo [LOI] Chua co thu muc vendor\. Vui long copy vendor\ hoac chay composer install --no-dev.
    exit /b 1
)

cd /d "%APP_DIR%"
"%PHP_BIN%" artisan optimize:clear
if errorlevel 1 exit /b 1
"%PHP_BIN%" artisan config:cache
if errorlevel 1 exit /b 1
"%PHP_BIN%" artisan route:cache
if errorlevel 1 exit /b 1
"%PHP_BIN%" artisan view:cache
if errorlevel 1 exit /b 1

echo.
echo [OK] Da lam moi va tao cache production thanh cong.
exit /b 0
