@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"

set PORT=8800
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

echo ======================================================================
echo  WEBSITE QUAN LY VA GIAI TRINH CA LAM VIEC - MAY CHU LOCALHOST:%PORT%
echo ======================================================================
echo Thu muc du an : %CD%
echo PHP Binary    : %PHP_BIN%
echo Dia chi chay  : http://localhost:%PORT%
echo.

if exist "%CD%\artisan" (
    echo [CHE DO] Ung dung Laravel (artisan serve)
    echo Luu y: Hay dam bao MySQL trong XAMPP Control Panel dang o trang thai Running.
    echo Nhan Ctrl+C trong cua so nay de dung dich vu.
    echo.
    start "" "http://localhost:%PORT%"
    "%PHP_BIN%" artisan serve --host=%HOST% --port=%PORT%
) else (
    echo [CHE DO] Giai doan 0 - Xem truoc Wireframe Prototype giao dien
    echo (Khi bat dau Giai doan 1 va co file artisan, file .bat nay se tu dong chuyen sang Laravel)
    echo Nhan Ctrl+C trong cua so nay de dung dich vu.
    echo.
    start "" "http://localhost:%PORT%"
    "%PHP_BIN%" -S %HOST%:%PORT% -t "%CD%\docs\prototype"
)

endlocal
pause
