@echo off
rem Gives the main administrator the first password again (admin:password), for a database whose password is forgotten.
if /i not "%~1"=="--in-window" (
    start "Fair Value - parol" cmd /k call "%~f0" --in-window
    exit /b
)
setlocal
chcp 65001 >nul
cd /d "%~dp0"
title Fair Value - parolni tiklash

if not exist "artisan" (
    echo Bu fayl fair-value papkasining ichida turishi kerak.
    goto :end
)
where php >nul 2>nul
if errorlevel 1 (
    echo PHP topilmadi. Avval Laravel Herd dasturini o'rnating: https://herd.laravel.com
    goto :end
)
if not exist ".env" goto :first
if not exist "database\database.sqlite" goto :first

echo Bosh administrator paroli boshlang'ich parolga qaytariladi.
echo Kiritilgan ma'lumotlar o'zgarmaydi.
echo.
call php artisan admin:password
goto :end

:first
echo Avval ISHGA-TUSHIRISH.bat ni bir marta ishga tushiring.

:end
echo.
echo Yopish uchun oynani yoping.
