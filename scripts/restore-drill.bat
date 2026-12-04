@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
echo ====================================================================
echo  DIEN TAP KIEM CHUNG KHOI PHUC (AN TOAN - CHE DO SANDBOX)
echo ====================================================================
powershell -NoProfile -ExecutionPolicy Bypass -File "%SCRIPT_DIR%restore-drill.ps1" %*
set "ERR=%ERRORLEVEL%"
if not "%ERR%"=="0" (
    echo [LOI] Dien tap khoi phuc that bai ^(ExitCode=%ERR%^).
    exit /b %ERR%
)
echo [OK] Dien tap khoi phuc dat 100%%.
exit /b 0
