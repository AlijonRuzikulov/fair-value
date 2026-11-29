@echo off
rem Opens in its own window that stays open, so that every message can be read.
if /i not "%~1"=="--in-window" (
    start "Fair Value" cmd /k call "%~f0" --in-window
    exit /b
)
setlocal
chcp 65001 >nul
cd /d "%~dp0"
title Fair Value
echo Fair Value ishga tushirilmoqda...
echo.

if not exist "artisan" (
    echo Bu fayl zipning ichidan ishga tushirildi.
    echo Avval zipni oching: o'ng tugma - "Extract All", keyin ochilgan
    echo fair-value papkasidagi ISHGA-TUSHIRISH.bat ni bosing.
    goto :end
)

rem PHP: Laravel Herd (https://herd.laravel.com) puts it on the computer.
rem Herd's "php" is itself a .bat file, so it is always run with "call".
where php >nul 2>nul
if errorlevel 1 (
    echo PHP topilmadi. Avval Laravel Herd dasturini o'rnating: https://herd.laravel.com
    echo O'rnatgach, kompyuterni qayta yoqing va shu faylni yana ishga tushiring.
    goto :end
)

call php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
if errorlevel 1 (
    echo PHP 8.3 yoki yangiroq kerak. Herd oynasida PHP 8.3 yoki 8.4 ni tanlang.
    goto :end
)

call php -r "foreach (['pdo_sqlite', 'mbstring', 'openssl', 'fileinfo'] as $e) { if (! extension_loaded($e)) { echo 'PHP kengaytmasi yoqilmagan: '.$e.PHP_EOL; exit(1); } }"
if errorlevel 1 (
    echo Herd oynasida PHP sozlamalaridan shu kengaytmani yoqing.
    goto :end
)

rem The first start: the settings, the key of this copy and an empty database.
if not exist ".env" copy ".env.example" ".env" >nul
findstr /b /c:"APP_KEY=base64:" ".env" >nul
if errorlevel 1 call php artisan key:generate --force
if not exist "database\database.sqlite" type nul > "database\database.sqlite"

rem Every start: the database is brought up to this version (entered data is kept).
call php artisan migrate --force
if errorlevel 1 (
    echo.
    echo Bazani tayyorlashda xato chiqdi. Shu oynaning rasmini yuboring.
    goto :end
)
call php artisan db:seed --force

echo.
echo  ============================================================
echo   Fair Value ishga tushdi.
echo.
echo   Shu kompyuterda:          http://127.0.0.1:8000/admin
echo   Shu tarmoqdagi (ofis Wi-Fi) boshqa kompyuter va telefonlarda:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%b in ("%%a") do echo                             http://%%b:8000/admin
echo.
echo   Birinchi kirish:  admin@fairvalue.uz  /  admin12345
echo   Kirgach parolni almashtiring: ism - Mening profilim.
echo   Parol esdan chiqqan yoki "noto'g'ri" desa: PAROL-TIKLASH.bat
echo.
echo   Windows "ruxsat berish" deb so'rasa - "Ruxsat berish" ni bosing,
echo   aks holda boshqa kompyuterlar kira olmaydi.
echo   Internetdan kirish havolasi uchun: LINK-OCHISH.bat
echo   Ishlab turishi uchun shu oynani YOPMANG.
echo  ============================================================
echo.

start "" cmd /c "timeout /t 4 /nobreak >nul & start http://127.0.0.1:8000/admin"
rem 0.0.0.0: the computers of the same network reach it too, at this computer's address and port 8000.
call php artisan serve --host=0.0.0.0 --port=8000

:end
echo.
echo Shu oynaning rasmini yuborishingiz mumkin. Yopish uchun oynani yoping.
