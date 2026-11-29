@echo off
rem Opens in its own window that stays open, so that the link and every message can be read.
if /i not "%~1"=="--in-window" (
    start "Fair Value - havola" cmd /k call "%~f0" --in-window
    exit /b
)
setlocal
chcp 65001 >nul
cd /d "%~dp0"
title Fair Value - internet havolasi
set "CF_URL=https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe"

if not exist "artisan" (
    echo Bu fayl fair-value papkasining ichida turishi kerak.
    goto :end
)

where php >nul 2>nul
if errorlevel 1 (
    echo PHP topilmadi. Avval Laravel Herd dasturini o'rnating: https://herd.laravel.com
    goto :end
)

echo Tizim ISHGA-TUSHIRISH.bat orqali ishlab turgan bo'lishi kerak.
echo.

rem cloudflared, the program that opens the link: downloaded once with Windows' own tools.
if exist "cloudflared.exe" goto :share
if exist "cloudflared-windows-amd64.exe" goto :share
echo cloudflared dasturi yuklab olinmoqda (bir marta, taxminan 55 MB)...
del "cloudflared.part" 2>nul
curl.exe -L --fail --retry 2 --progress-bar -o "cloudflared.part" "%CF_URL%"
if not errorlevel 1 goto :downloaded
echo Boshqa usul bilan urinib ko'rilmoqda...
del "cloudflared.part" 2>nul
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ProgressPreference='SilentlyContinue'; [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest -UseBasicParsing -Uri '%CF_URL%' -OutFile 'cloudflared.part'"
if not errorlevel 1 goto :downloaded
rem Outside a ( ) block: a bracket in the folder's name would end the block early.
del "cloudflared.part" 2>nul
echo.
echo Yuklab bo'lmadi. Brauzerda shu manzilni oching, fayl yuklanadi:
echo   %CF_URL%
echo Yuklangan faylni shu papkaga qo'ying va LINK-OCHISH.bat ni qayta bosing:
echo   %CD%
goto :end

:downloaded
move /y "cloudflared.part" "cloudflared.exe" >nul
echo Yuklandi.
echo.

:share
call php artisan share

:end
echo.
echo Havolani yopish uchun shu oynani yoping.
