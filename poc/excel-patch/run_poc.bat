@echo off
chcp 65001 >nul
set PHP_BIN=C:\xampp\php\php.exe

if not exist "%PHP_BIN%" (
    where php >nul 2>&1
    if %ERRORLEVEL% NEQ 0 (
        echo [LOI] Khong tim thay php.exe tai C:\xampp\php\php.exe hoac trong PATH.
        pause
        exit /b 1
    )
    set PHP_BIN=php
)

if "%~1"=="" (
    echo Khong truyen file dau vao -> Tao va chay voi file mau mo phong Phu luc A...
    "%PHP_BIN%" "%~dp0create_sample_fixture.php"
    "%PHP_BIN%" "%~dp0run_poc.php"
) else (
    echo Chay POC tren file thuc te: %~1
    "%PHP_BIN%" "%~dp0run_poc.php" "%~1"
)

echo.
echo === CHAY KIEM CHUNG TU DONG ===
"%PHP_BIN%" "%~dp0verify_poc.php"
echo.
echo Hay mo 2 file ket qua trong thu muc output\ bang Microsoft Excel de kiem tra truc quan!
pause
