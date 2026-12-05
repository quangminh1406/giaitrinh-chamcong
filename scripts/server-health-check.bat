@echo off
setlocal
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0server-health-check.ps1" %*
exit /b %ERRORLEVEL%
