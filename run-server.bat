@echo off
title Dauroh Syaikh - Local Server
cd /d "%~dp0"
echo Menjalankan server lokal di http://127.0.0.1:8088
echo Tekan Ctrl+C untuk berhenti.
php -S 127.0.0.1:8088
pause
