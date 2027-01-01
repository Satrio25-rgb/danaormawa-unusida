@echo off
title DanaOrmawa UNUSIDA
cd /d "%~dp0"
set "DANA_PHP=%~dp0php"
set "PHPRC=%~dp0php"
set "PHP=%~dp0php\php.exe"

if not exist "%PHP%" (
    echo Ekstrak dulu seluruh isi ZIP, lalu jalankan mulai.bat dari folder hasil ekstrak.
    goto gagal
)

if not exist .env copy .env.example .env >nul
findstr /b /c:"APP_KEY=base64:" .env >nul
if errorlevel 1 (
    "%PHP%" artisan key:generate --force || goto gagal
)

if not exist database\database.sqlite (
    echo Menyiapkan database untuk pertama kali...
    type nul > database\database.sqlite
    "%PHP%" artisan migrate --seed --force || goto gagal_db
)
"%PHP%" artisan migrate --force || goto gagal

if exist public\storage rmdir public\storage 2>nul
if not exist public\storage "%PHP%" artisan storage:link >nul

netstat -ano | findstr /c:"127.0.0.1:8000 " | findstr LISTENING >nul
if not errorlevel 1 (
    echo Port 8000 sedang dipakai. Tutup jendela DanaOrmawa atau aplikasi lain yang memakainya.
    goto gagal
)

echo.
echo Web berjalan di http://127.0.0.1:8000
echo Tutup jendela ini untuk menghentikan.
start "" /min cmd /c "ping -n 3 127.0.0.1 >nul & start http://127.0.0.1:8000"
cd public
"%PHP%" -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
pause
exit /b

:gagal_db
del database\database.sqlite
:gagal
echo.
echo Gagal menjalankan. Lihat pesan di atas.
pause
exit /b 1
