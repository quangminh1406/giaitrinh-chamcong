@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"

set PORT=6600
set HOST=127.0.0.1
set PHP_BIN=C:\xampp\php\php.exe

if not exist "%PHP_BIN%" (
    where php >nul 2>&1
    if %ERRORLEVEL% NEQ 0 (
        echo [LOI] Khong tim thay PHP tai C:\xampp\php\php.exe hoac trong PATH.
        echo Vui long kiem tra lai duong dan XAMPP tren may cua ban.
        pause
        exit /b 1
    )
    set PHP_BIN=php
)

REM Kiem tra xem cong 6600 co dang bi chiem dung khong
netstat -ano | findstr /R /C:":%PORT% .*LISTENING" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo [CANH BAO] Cong %PORT% dang duoc mot tien trinh khac su dung!
    netstat -ano | findstr /R /C:":%PORT% .*LISTENING"
    echo Hay kiem tra xem dich vu da chay san tai http://localhost:%PORT% chua.
    pause
    exit /b 1
)

echo ======================================================================
echo  WEBSITE QUAN LY VA GIAI TRINH CA LAM VIEC - MAY CHU LOCALHOST:%PORT%
echo ======================================================================
echo Thu muc du an : %CD%
echo PHP Binary    : %PHP_BIN%
echo Dia chi chay  : http://localhost:%PORT%
echo.

if exist "%CD%\artisan" (
    echo [CHE DO] Ung dung Laravel (artisan serve)
    echo Luu y: Neu dung MySQL XAMPP trong .env, hay dam bao MySQL dang Running.
    echo Nhan Ctrl+C trong cua so nay de dung dich vu.
    echo.
    start "" "http://localhost:%PORT%"
    "%PHP_BIN%" artisan serve --host=%HOST% --port=%PORT%
) else (
    echo [CHE DO] Giai doan 0 - Xem truoc Wireframe Prototype giao dien
    echo Nhan Ctrl+C trong cua so nay de dung dich vu.
    echo.
    start "" "http://localhost:%PORT%"
    "%PHP_BIN%" -S %HOST%:%PORT% -t "%CD%\docs\prototype"
)

endlocal
pause
