@echo off
cd C:\xampp\htdocs\turnero
C:\xampp\php\php.exe artisan urgencias:sincronizar-triage >> C:\xampp\htdocs\turnero\storage\logs\bat-debug.log 2>&1