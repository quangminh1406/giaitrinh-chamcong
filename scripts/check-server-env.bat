@echo off
chcp 65001 >nul
echo ======================================================================
echo  KIEM TRA MOI TRUONG MAY CHU WINDOWS SERVER 2016 + XAMPP (READ-ONLY)
echo ======================================================================
echo Script nay CHI DOC thong tin, khong thay doi bat ky cau hinh nao.
echo.

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0check-server-env.ps1" -OutputFile "%~dp0server-env-report.txt"

echo.
echo Hoan tat! File bao cao nam tai: %~dp0server-env-report.txt
pause
