@echo off
chcp 65001 >nul
setlocal EnableExtensions EnableDelayedExpansion

REM ============================================================================
REM  DEPLOY_FULL.bat - TAI TOAN BO MA NGUON TU GITHUB (AN TOAN CHO PRODUCTION)
REM  - Tu dong xac dinh thu muc chua file BAT (khong co dinh o dia / duong dan)
REM  - Clone vao thu muc tam truoc, sau do copy bo sung/cap nhat AN TOAN
REM  - KHONG xoa thu muc du an, KHONG ghi de .env, file upload trong storage,
REM    vendor, storage\logs\*.log, database\*.sqlite hay cac file cuc bo khac
REM  - KHONG tu dong chay database migration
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
set "LOG_FILE=%LOG_DIR%\deploy_full_%STAMP%.log"
set "BACKUP_DIR=%LOG_DIR%\backup_full_%STAMP%"
set "STAGE_DIR=%TEMP%\giaitrinh_deploy_full_%STAMP%"
set "EXIT_CODE=0"

call :log "======================================================================"
call :log " DEPLOY_FULL - TAI TOAN BO SOURCE CODE TU GITHUB"
call :log "======================================================================"
call :log "Thoi gian      : %DATE% %TIME%"
call :log "Thu muc dich   : %APP_DIR%"
call :log "Repository     : %REPO_URL%"
call :log "Nhanh (branch) : %BRANCH%"
call :log "File log       : %LOG_FILE%"
call :log ""

REM --- BUOC 1: Kiem tra Git ---
call :log "[1/6] Kiem tra cai dat Git..."
where git >nul 2>&1
if errorlevel 1 (
    call :log "[LOI] Khong tim thay Git trong he thong."
    call :log "Huong dan xu ly:"
    call :log "  1. Tai Git for Windows tai: https://git-scm.com/download/win"
    call :log "  2. Cai dat voi tuy chon 'Git from the command line and also from 3rd-party software'."
    call :log "  3. Mo lai cua so CMD va chay lai DEPLOY_FULL.bat."
    set "EXIT_CODE=1"
    goto :finish
)
for /f "delims=" %%v in ('git --version 2^>^&1') do call :log "  - %%v"

REM --- BUOC 2: Kiem tra ket noi toi GitHub truoc khi dong vao thu muc cuc bo ---
call :log "[2/6] Kiem tra ket noi toi repository..."
git ls-remote --heads "%REPO_URL%" "%BRANCH%" >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    call :log "[LOI] Khong the ket noi toi repository hoac khong tim thay nhanh '%BRANCH%'."
    call :log "  - Kiem tra ket noi Internet / firewall / proxy."
    call :log "  - Neu repository la Private, hay dang nhap Git Credential Manager hoac SSH key."
    call :log "  - Khong co file cuc bo nao bi thay doi."
    set "EXIT_CODE=1"
    goto :finish
)
call :log "  - Ket noi repository thanh cong."

REM --- BUOC 3: Kiem tra trang thai thu muc hien tai va canh bao thay doi cuc bo ---
call :log "[3/6] Kiem tra trang thai source code hien tai..."
set "HAS_EXISTING_GIT=0"
set "HAS_LOCAL_DIRTY=0"

if exist "%APP_DIR%\.git" (
    set "HAS_EXISTING_GIT=1"
    call :log "  - Phat hien thu muc da co Git repository (.git)."
    git -C "%APP_DIR%" status --porcelain > "%TEMP%\gt_status_%STAMP%.tmp" 2>&1
    for %%A in ("%TEMP%\gt_status_%STAMP%.tmp") do (
        if %%~zA GTR 0 set "HAS_LOCAL_DIRTY=1"
    )
    if "!HAS_LOCAL_DIRTY!"=="1" (
        call :log "  [CANH BAO] Phat hien cac thay doi cuc bo chua duoc sao luu/commit:"
        for /f "delims=" %%l in ('type "%TEMP%\gt_status_%STAMP%.tmp"') do call :log "     %%l"
        call :log ""
        if /i not "%AUTO_CONFIRM%"=="Y" (
            set /p "CONFIRM=Ban co chac muon tiep tuc tai full (file .env, storage uploads, vendor van duoc bao ve)? [Y/N]: "
            if /i not "!CONFIRM!"=="Y" (
                call :log "  - Nguoi dung da huy thao tac de sao luu truoc."
                del /q "%TEMP%\gt_status_%STAMP%.tmp" >nul 2>&1
                set "EXIT_CODE=1"
                goto :finish
            )
        )
    ) else (
        call :log "  - Trang thai Git cuc bo sach."
    )
    del /q "%TEMP%\gt_status_%STAMP%.tmp" >nul 2>&1
) else (
    if exist "%APP_DIR%\artisan" (
        call :log "  [CANH BAO] Phat hien da co source code (khong co .git) trong thu muc nay."
        call :log "  - Script se sao luu .env va chi ghi bo sung/cap nhat file source, KHONG xoa du lieu cuc bo."
        if /i not "%AUTO_CONFIRM%"=="Y" (
            set /p "CONFIRM=Tiep tuc tai full vao thu muc hien tai? [Y/N]: "
            if /i not "!CONFIRM!"=="Y" (
                call :log "  - Nguoi dung da huy thao tac."
                set "EXIT_CODE=1"
                goto :finish
            )
        )
    ) else (
        call :log "  - Thu muc chua co source code, san sang cai moi."
    )
)

REM --- BUOC 4: Sao luu an toan file cau hinh quan trong truoc khi tai ---
call :log "[4/6] Sao luu bao ve cau hinh cuc bo (neu ton tai)..."
set "HAD_ENV=0"
if exist "%APP_DIR%\.env" (
    set "HAD_ENV=1"
    if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
    copy /Y "%APP_DIR%\.env" "%BACKUP_DIR%\.env" >nul 2>&1
    call :log "  - Da sao luu .env vao: %BACKUP_DIR%\.env"
) else (
    call :log "  - Chua co file .env cuc bo."
)

REM --- BUOC 5: Clone an toan vao thu muc tam ---
call :log "[5/6] Dang tai toan bo ma nguon vao thu muc tam..."
if exist "%STAGE_DIR%" rmdir /s /q "%STAGE_DIR%" >nul 2>&1
git clone --branch "%BRANCH%" "%REPO_URL%" "%STAGE_DIR%" >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    call :log "[LOI] Tai ma nguon (git clone) that bai. Xem chi tiet trong log: %LOG_FILE%"
    call :log "  - Thu muc du an %APP_DIR% van duoc giu nguyen ven."
    set "EXIT_CODE=1"
    goto :finish
)
for /f "delims=" %%c in ('git -C "%STAGE_DIR%" log -1 --oneline 2^>^&1') do call :log "  - Phien ban vua tai: %%c"

REM --- BUOC 6: Dong bo an toan vao APP_DIR (KHONG /MIR, KHONG /PURGE, BAO VE DU LIEU) ---
call :log "[6/6] Dang cap nhat ma nguon vao %APP_DIR% (bao ve .env, file upload, vendor, du lieu cuc bo)..."

REM Khong dung /MIR hay /PURGE -> robocopy KHONG BAO GIO xoa file cuc bo, file upload hay du lieu phat sinh.
REM Khong ghi de DEPLOY_FULL.bat dang chay de tranh loi batch byte-offset.
set "XD_LIST="%STAGE_DIR%\vendor" "%STAGE_DIR%\node_modules" "%STAGE_DIR%\deploy_logs" "%STAGE_DIR%\releases" "%STAGE_DIR%\backups" "%STAGE_DIR%\.tools""
if "%HAS_EXISTING_GIT%"=="1" (
    set "XD_LIST=!XD_LIST! "%STAGE_DIR%\.git""
)

robocopy "%STAGE_DIR%" "%APP_DIR%" /E /R:2 /W:1 /NP /NFL /NDL /XD !XD_LIST! /XF .env *.sqlite *.log DEPLOY_FULL.bat >> "%LOG_FILE%" 2>&1
set "RC=!ERRORLEVEL!"

REM Trong Windows robocopy: ma 0..7 la thanh cong, >=8 la loi
if !RC! GEQ 8 (
    call :log "[LOI] Qua trinh copy ma nguon (robocopy) gap loi (ma: !RC!). Xem log: %LOG_FILE%"
    set "EXIT_CODE=1"
    goto :cleanup
)

REM Neu da co .git tu truoc -> dong bo lai remote va fetch de DEPLOY_UPDATE.bat hoat dong chuan
if "%HAS_EXISTING_GIT%"=="1" (
    git -C "%APP_DIR%" remote set-url origin "%REPO_URL%" >> "%LOG_FILE%" 2>&1
    git -C "%APP_DIR%" fetch origin "%BRANCH%" >> "%LOG_FILE%" 2>&1
)

REM Bao dam .env cuc bo con nguyen ven
if "%HAD_ENV%"=="1" (
    if not exist "%APP_DIR%\.env" (
        copy /Y "%BACKUP_DIR%\.env" "%APP_DIR%\.env" >nul 2>&1
        call :log "  - Da khoi phuc .env tu ban sao luu."
    )
)

REM Bao dam cac thu muc luu tru rieng ton tai
if not exist "%APP_DIR%\storage\app\private\excel_originals" mkdir "%APP_DIR%\storage\app\private\excel_originals" >nul 2>&1
if not exist "%APP_DIR%\storage\app\private\excel_exports" mkdir "%APP_DIR%\storage\app\private\excel_exports" >nul 2>&1
if not exist "%APP_DIR%\storage\app\private\evidence" mkdir "%APP_DIR%\storage\app\private\evidence" >nul 2>&1
if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs" >nul 2>&1

set "EXIT_CODE=0"
call :log ""
call :log "======================================================================"
call :log " [THANH CONG] DA TAI TOAN BO MA NGUON AN TOAN"
call :log "======================================================================"
call :log "Cac buoc tiep theo (THUC HIEN THU CONG - script KHONG tu dong chay DB):"
if "%HAD_ENV%"=="0" (
    call :log "  1. Copy .env.example thanh .env va dien thong tin DB / APP_URL phu hop."
) else (
    call :log "  1. File .env cuc bo da duoc giu nguyen (ban sao luu tai %BACKUP_DIR%\.env)."
)
if not exist "%APP_DIR%\vendor\autoload.php" (
    call :log "  2. Thu muc vendor\ chua co: copy vendor\ tu goi release hoac chay composer install --no-dev."
)
call :log "  3. SAO LUU DATABASE truoc, sau do neu can cap nhat CSDL hay chay thu cong:"
call :log "       C:\xampp\php\php.exe artisan migrate --force"
call :log "  4. Lam moi cache Laravel (khong anh huong IC Checklist / eContract):"
call :log "       C:\xampp\php\php.exe artisan optimize:clear"
call :log "  5. Chay thu local tai http://localhost:6600 bang file: start-local.bat"

:cleanup
if exist "%STAGE_DIR%" rmdir /s /q "%STAGE_DIR%" >nul 2>&1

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
