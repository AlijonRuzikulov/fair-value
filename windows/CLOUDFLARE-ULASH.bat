@echo off
rem Keeps the token of a tunnel of your own Cloudflare account (share:token): LINK-OCHISH.bat then opens
rem the address set in Cloudflare, the same every time (it needs a domain of your own). Once set, running it
rem again offers to remove it: back to the free link, new each time.
if /i not "%~1"=="--in-window" (
    start "Fair Value - Cloudflare" cmd /k call "%~f0" --in-window %1
    exit /b
)
setlocal
chcp 65001 >nul
cd /d "%~dp0"
title Fair Value - Cloudflare tunnel

if not exist "artisan" (
    echo Bu fayl fair-value papkasining ichida turishi kerak.
    goto :end
)
where php >nul 2>nul
if errorlevel 1 (
    echo PHP topilmadi. Avval Laravel Herd dasturini o'rnating: https://herd.laravel.com
    goto :end
)
if not exist ".env" (
    echo Avval ISHGA-TUSHIRISH.bat ni bir marta ishga tushiring.
    goto :end
)
if /i "%~2"=="unut" (
    call php artisan share:token --forget
    goto :end
)

call php artisan share:token

:end
echo.
echo Yopish uchun oynani yoping.
