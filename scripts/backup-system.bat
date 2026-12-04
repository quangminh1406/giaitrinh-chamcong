@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
echo ====================================================================
echo  SAO LUU HE THONG QUAN LY VA GIAI TRINH CA LAM VIEC
echo ====================================================================
powershell -NoProfile -ExecutionPolicy Bypass -File "%SCRIPT_DIR%backup-system.ps1" %*
set "ERR=%ERRORLEVEL%"
if not "%ERR%"=="0" (
    echo [LOI] Qua trinh sao luu that bai ^(ExitCode=%ERR%^). Vui long kiem tra log!
    exit /b %ERR%
)
echo [OK] Sao luu thanh cong.
exit /b 0
