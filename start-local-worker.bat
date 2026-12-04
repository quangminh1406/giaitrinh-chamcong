@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"

set PHP_BIN=C:\xampp\php\php.exe
if not exist "%PHP_BIN%" set PHP_BIN=php

echo ======================================================================
echo  QUEUE WORKER LOCAL (DUNG KHI TEST IMPORT EXCEL / EMAIL TU GIAI DOAN 1)
echo ======================================================================

if not exist "%CD%\artisan" (
    echo [THONG BAO] Chua khoi tao ung dung Laravel (chua co file artisan).
    echo File nay se hoat dong tu Giai doan 1 tro di.
    pause
    exit /b 0
)

echo Dang chay Laravel Queue Worker (database driver)...
echo Nhan Ctrl+C de dung.
echo.
"%PHP_BIN%" artisan queue:work database --sleep=2 --tries=3 --timeout=180
endlocal
pause
