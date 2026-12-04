@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0\.."

set REPO_URL=https://github.com/quangminh1406/giaitrinh-chamcong.git

echo ======================================================================
echo  DAY MA NGUON LEN GITHUB: %REPO_URL%
echo ======================================================================

where git >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo [LOI] Khong tim thay Git trong PATH.
    pause
    exit /b 1
)

if not exist ".git" (
    echo [1/5] Khoi tao Git repository...
    git init
    git branch -M main
)

git remote get-url origin >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo [2/5] Them remote origin...
    git remote add origin %REPO_URL%
) else (
    echo [2/5] Cap nhat remote origin...
    git remote set-url origin %REPO_URL%
)

echo [3/5] Kiem tra trang thai file (dam bao KHONG co .env hay du lieu nhay cam)...
git status

echo.
set /p COMMIT_MSG="Nhap noi dung commit (bo trong de dung 'Update project'): "
if "%COMMIT_MSG%"=="" set COMMIT_MSG=Update project

echo [4/5] Stage va commit...
git add .
git commit -m "%COMMIT_MSG%"

echo [5/5] Day len GitHub (branch main)...
git push -u origin main

echo.
echo Hoan tat!
endlocal
pause
