@echo off
chcp 65001 >nul
C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan schedule:run >> C:\xampp\htdocs\giaitrinh-chamcong\storage\logs\scheduler.log 2>&1
