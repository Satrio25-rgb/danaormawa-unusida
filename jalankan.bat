@echo off
cd /d "%~dp0"

if not exist vendor\autoload.php (
    call composer install || goto gagal
)
if not exist .env (
    copy .env.example .env >nul || goto gagal
)
findstr /b /c:"APP_KEY=base64:" .env >nul
if errorlevel 1 (
    php artisan key:generate || goto gagal
)

findstr /b /c:"DB_CONNECTION=sqlite" .env >nul
if errorlevel 1 (
    echo File .env belum memakai SQLite. Ubah menjadi DB_CONNECTION=sqlite
    echo lalu hapus atau beri # pada baris DB_HOST sampai DB_PASSWORD.
    goto gagal
)

if not exist database\database.sqlite (
    type nul > database\database.sqlite
    php artisan migrate --seed --force || (del database\database.sqlite & goto gagal)
) else (
    php artisan migrate --force || goto gagal
)

if not exist public\storage (
    php artisan storage:link || goto gagal
)
if not exist public\build\manifest.json (
    call npm install --ignore-scripts || goto gagal
    call npm run build || goto gagal
)

echo Buka http://127.0.0.1:8000  ^(Ctrl+C untuk berhenti^)
php artisan serve
pause
exit /b

:gagal
echo Gagal. Lihat pesan di atas.
pause
exit /b 1
