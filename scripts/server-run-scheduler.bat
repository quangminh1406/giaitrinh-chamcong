@echo off
setlocal
chcp 65001 >nul
for %%I in ("%~dp0..") do set "APP_DIR=%%~fI"
set "PHP_BIN=C:\xampp\php\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"
if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs"
"%PHP_BIN%" "%APP_DIR%\artisan" schedule:run >> "%APP_DIR%\storage\logs\scheduler.log" 2>&1
exit /b %ERRORLEVEL%
