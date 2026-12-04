@echo off
chcp 65001 >nul
setlocal EnableExtensions EnableDelayedExpansion

REM ============================================================================
REM  DEPLOY_UPDATE.bat - CHI TAI CAC THAY DOI MOI NHAT TU GITHUB (AN TOAN)
REM  - Tu dong xac dinh thu muc chua file BAT (khong co dinh o dia / duong dan)
REM  - Kiem tra Git va canh bao/dung ngay neu co file tracked bi sua cuc bo
REM  - Tu dong sao luu .env truoc khi pull
REM  - Chi dung 'git pull --ff-only' (KHONG --force, KHONG reset --hard, KHONG clean)
REM  - KHONG ghi de .env, storage\app\private, vendor, du lieu nguoi dung
REM  - KHONG tu dong chay database migration (chi canh bao neu co migration moi)
REM  - Khong chua mat khau hay thong tin dang nhap GitHub
REM ============================================================================

set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

if defined DEPLOY_REPO_URL (
    set "REPO_URL=%DEPLOY_REPO_URL%"
) else (
    set "REPO_URL=https://github.com/quangminh1406/giaitrinh-chamcong.git"
)

if defined DEPLOY_BRANCH (
    set "BRANCH=%DEPLOY_BRANCH%"
) else (
    set "BRANCH=main"
)

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss" 2^>nul') do set "STAMP=%%i"
if not defined STAMP set "STAMP=%RANDOM%_%RANDOM%"

set "LOG_DIR=%APP_DIR%\deploy_logs"
if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"
set "LOG_FILE=%LOG_DIR%\deploy_update_%STAMP%.log"
set "BACKUP_DIR=%LOG_DIR%\backup_update_%STAMP%"
set "EXIT_CODE=0"

call :log "======================================================================"
call :log " DEPLOY_UPDATE - CHI CAP NHAT THAY DOI MOI NHAT TU GITHUB"
call :log "======================================================================"
call :log "Thoi gian      : %DATE% %TIME%"
call :log "Thu muc du an  : %APP_DIR%"
call :log "Repository     : %REPO_URL%"
call :log "Nhanh (branch) : %BRANCH%"
call :log "File log       : %LOG_FILE%"
call :log ""

REM --- BUOC 1: Kiem tra Git ---
call :log "[1/6] Kiem tra cai dat Git..."
where git >nul 2>&1
if errorlevel 1 (
    call :log "[LOI] Khong tim thay Git trong he thong."
    call :log "Huong dan: Cai dat Git for Windows (https://git-scm.com/download/win), them vao PATH roi chay lai."
    set "EXIT_CODE=1"
    goto :finish
)
for /f "delims=" %%v in ('git --version 2^>^&1') do call :log "  - %%v"

REM --- BUOC 2: Kiem tra thu muc da duoc khoi tao Git chua ---
call :log "[2/6] Kiem tra cau truc Git cuc bo..."
if not exist "%APP_DIR%\.git" (
    call :log "[LOI] Thu muc hien tai chua co .git (chua duoc khoi tao bang Git)."
    call :log "  - Vui long chay DEPLOY_FULL.bat truoc de tai ma nguon ban dau an toan."
    set "EXIT_CODE=1"
    goto :finish
)

git -C "%APP_DIR%" remote get-url origin > "%TEMP%\gt_origin_%STAMP%.tmp" 2>&1
if errorlevel 1 (
    call :log "  - Chua co remote 'origin', dang gan remote: %REPO_URL%"
    git -C "%APP_DIR%" remote add origin "%REPO_URL%" >> "%LOG_FILE%" 2>&1
) else (
    for /f "delims=" %%r in ('type "%TEMP%\gt_origin_%STAMP%.tmp"') do set "CURR_ORIGIN=%%r"
    call :log "  - Remote hien tai: !CURR_ORIGIN!"
)
del /q "%TEMP%\gt_origin_%STAMP%.tmp" >nul 2>&1

REM --- BUOC 3: Kiem tra trang thai file cuc bo (chan ghi de nham) ---
call :log "[3/6] Kiem tra thay doi cuc bo chua duoc sao luu..."
git -C "%APP_DIR%" status --porcelain --untracked-files=no > "%TEMP%\gt_tracked_%STAMP%.tmp" 2>&1
set "TRACKED_DIRTY=0"
for %%A in ("%TEMP%\gt_tracked_%STAMP%.tmp") do (
    if %%~zA GTR 0 set "TRACKED_DIRTY=1"
)

if "%TRACKED_DIRTY%"=="1" (
    call :log "[CANH BAO - TAM DUNG] Phat hien file ma nguon dang bi chinh sua cuc bo:"
    for /f "delims=" %%l in ('type "%TEMP%\gt_tracked_%STAMP%.tmp"') do call :log "     %%l"
    call :log ""
    call :log "De bao ve thay doi cuc bo, DEPLOY_UPDATE.bat KHONG tu y ghi de."
    call :log "Huong dan xu ly an toan:"
    call :log "  - Kiem tra thay doi bang lenh: git diff"
    call :log "  - Sao luu tam bang lenh     : git stash push -m backup_truoc_update"
    call :log "  - Sau do chay lai DEPLOY_UPDATE.bat."
    del /q "%TEMP%\gt_tracked_%STAMP%.tmp" >nul 2>&1
    set "EXIT_CODE=1"
    goto :finish
)
del /q "%TEMP%\gt_tracked_%STAMP%.tmp" >nul 2>&1
call :log "  - Khong co xung dot file tracked cuc bo."

REM --- BUOC 4: Sao luu bao ve .env truoc khi cap nhat ---
call :log "[4/6] Sao luu bao ve .env (neu ton tai)..."
set "HAD_ENV=0"
if exist "%APP_DIR%\.env" (
    set "HAD_ENV=1"
    if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
    copy /Y "%APP_DIR%\.env" "%BACKUP_DIR%\.env" >nul 2>&1
    call :log "  - Da sao luu .env vao: %BACKUP_DIR%\.env"
) else (
    call :log "  - Khong thay .env trong thu muc."
)

REM --- BUOC 5: Fetch va kiem tra danh sach file thay doi ---
call :log "[5/6] Dang kiem tra cac thay doi moi tu GitHub (git fetch)..."
git -C "%APP_DIR%" fetch origin "%BRANCH%" >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    call :log "[LOI] Khong the tai thong tin tu GitHub (git fetch that bai). Xem log: %LOG_FILE%"
    set "EXIT_CODE=1"
    goto :finish
)

set "INCOMING_COUNT=0"
for /f %%n in ('git -C "%APP_DIR%" rev-list --count HEAD..origin/%BRANCH% 2^>nul') do set "INCOMING_COUNT=%%n"

if "%INCOMING_COUNT%"=="0" (
    call :log "  - [OK] Ma nguon da o phien ban moi nhat. Khong co file nao can cap nhat."
    set "EXIT_CODE=0"
    goto :finish
)

call :log "  - Phat hien %INCOMING_COUNT% commit moi. Danh sach file se duoc cap nhat:"
git -C "%APP_DIR%" diff --name-status HEAD..origin/%BRANCH% > "%TEMP%\gt_diff_%STAMP%.tmp" 2>&1
set "HAS_MIGRATION=0"
set "HAS_COMPOSER=0"
set "ENV_IN_REPO=0"

for /f "delims=" %%d in ('type "%TEMP%\gt_diff_%STAMP%.tmp"') do (
    call :log "     %%d"
)
findstr /I "database/migrations/" "%TEMP%\gt_diff_%STAMP%.tmp" >nul 2>&1 && set "HAS_MIGRATION=1"
findstr /I "composer.json composer.lock" "%TEMP%\gt_diff_%STAMP%.tmp" >nul 2>&1 && set "HAS_COMPOSER=1"
findstr /R /I "	\.env$" "%TEMP%\gt_diff_%STAMP%.tmp" >nul 2>&1 && set "ENV_IN_REPO=1"
del /q "%TEMP%\gt_diff_%STAMP%.tmp" >nul 2>&1

if "%ENV_IN_REPO%"=="1" (
    call :log "[LOI BAO MAT] Phat hien file .env nam trong commit tren GitHub. Dung cap nhat de tranh ghi de .env may chu."
    set "EXIT_CODE=1"
    goto :finish
)

REM --- BUOC 6: Ap dung chi cac thay doi (Fast-Forward Only - khong xoa file cuc bo) ---
call :log "[6/6] Dang cap nhat cac file thay doi (git pull --ff-only)..."
git -C "%APP_DIR%" pull --ff-only origin "%BRANCH%" >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    call :log "[LOI] Khong the cap nhat fast-forward (nhanh cuc bo va GitHub da phan nhanh hoac co xung dot)."
    call :log "  - Khong co file du lieu nao bi xoa. Vui long kiem tra git status va log: %LOG_FILE%"
    set "EXIT_CODE=1"
    goto :finish
)

if "%HAD_ENV%"=="1" (
    if not exist "%APP_DIR%\.env" (
        copy /Y "%BACKUP_DIR%\.env" "%APP_DIR%\.env" >nul 2>&1
        call :log "  - Da khoi phuc .env tu ban sao luu."
    )
)

for /f "delims=" %%c in ('git -C "%APP_DIR%" log -1 --oneline 2^>^&1') do set "NEW_HEAD=%%c"

set "EXIT_CODE=0"
call :log ""
call :log "======================================================================"
call :log " [THANH CONG] DA CAP NHAT %INCOMING_COUNT% COMMIT MOI AN TOAN"
call :log " Phien ban hien tai: !NEW_HEAD!"
call :log "======================================================================"
call :log "Cac viec can kiem tra (THUC HIEN THU CONG):"
if "%HAS_COMPOSER%"=="1" (
    call :log "  [LUU Y] composer.json / composer.lock co thay doi - hay cap nhat thu muc vendor\ neu can."
)
if "%HAS_MIGRATION%"=="1" (
    call :log "  [QUAN TRONG] Phat hien co MIGRATION DATABASE MOI:"
    call :log "    1. Chay backup DB truoc: C:\xampp\giaitrinh-ops\scripts\backup-db.bat"
    call :log "    2. Sau do chay thu cong: C:\xampp\php\php.exe artisan migrate --force"
) else (
    call :log "  - Khong co migration database moi trong dot cap nhat nay."
)
call :log "  - Lam moi cache Laravel: C:\xampp\php\php.exe artisan optimize:clear"
call :log "  - Kiem tra lai website moi (va xac nhan IC Checklist, eContract van binh thuong)."

:finish
call :log "Ket thuc luc: %DATE% %TIME% (ExitCode=%EXIT_CODE%)"
echo.
echo Chi tiet log duoc luu tai: %LOG_FILE%
if not defined NO_PAUSE pause
endlocal & exit /b %EXIT_CODE%

:log
set "LOG_MSG=%~1"
if not defined LOG_MSG (
    echo.
    echo.>> "%LOG_FILE%"
) else (
    echo(!LOG_MSG!
    echo(!LOG_MSG!>> "%LOG_FILE%"
)
exit /b 0
