@echo off
chcp 65001 >nul
C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan queue:work database --stop-when-empty --max-time=50 --tries=3 --timeout=180 >> C:\xampp\htdocs\giaitrinh-chamcong\storage\logs\queue.log 2>&1
