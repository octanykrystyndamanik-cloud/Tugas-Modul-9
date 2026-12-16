@echo off
setlocal
cd /d "%~dp0"
echo ========================================
echo   KLINIK SEHAT - SETUP LARAVEL
 echo ========================================
if not exist vendor\autoload.php (
  echo [1/5] Menjalankan composer install...
  composer install
  if errorlevel 1 goto :error
) else (echo [1/5] Dependency sudah tersedia.)
if not exist .env copy .env.example .env >nul
if not exist database\database.sqlite type nul > database\database.sqlite
 echo [2/5] Membuat APP_KEY...
php artisan key:generate
if errorlevel 1 goto :error
 echo [3/5] Menjalankan migration dan data demo...
php artisan migrate:fresh --seed
if errorlevel 1 goto :error
 echo [4/5] Membersihkan cache...
php artisan optimize:clear
 echo [5/5] Menjalankan server...
php artisan serve
exit /b 0
:error
echo.
echo SETUP GAGAL. Pastikan PHP dan Composer sudah terpasang dan masuk PATH.
pause
exit /b 1
