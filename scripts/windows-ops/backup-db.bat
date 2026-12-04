@echo off
chcp 65001 >nul
REM Sao luu database RIENG cua website Giai trinh Ca (KHONG cham vao DB IC Checklist)
setlocal
set MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
set DB_HOST=127.0.0.1
set DB_NAME=giaitrinh_chamcong
set DB_USER=giaitrinh_app
REM Thiet lap mat khau trong bien moi truong he thong hoac sua tai may chu production (KHONG commit len Git)
set DB_PASS=THAY_MAT_KHAU_TAI_MAY_CHU
set BACKUP_DIR=C:\xampp\giaitrinh-ops\backups\db

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

for /f "tokens=1-3 delims=/ " %%a in ('date /t') do set TODAY=%%c%%b%%a
for /f "tokens=1-2 delims=: " %%a in ('time /t') do set NOW=%%a%%b
set STAMP=%TODAY%_%NOW: =0%

"%MYSQLDUMP%" -h %DB_HOST% -u %DB_USER% -p%DB_PASS% --single-transaction --routines --triggers %DB_NAME% > "%BACKUP_DIR%\%DB_NAME%_%STAMP%.sql"

if %ERRORLEVEL% EQU 0 (
    echo [%date% %time%] Backup thanh cong: %BACKUP_DIR%\%DB_NAME%_%STAMP%.sql
    REM Xoa cac ban backup cu hon 30 ngay
    forfiles /p "%BACKUP_DIR%" /m *.sql /d -30 /c "cmd /c del @path" 2>nul
) else (
    echo [%date% %time%] LOI backup database %DB_NAME%!
)
endlocal
