@echo off
setlocal
cd /d "%~dp0"

echo ================================================
echo   KLINIK SEHAT - SETUP XAMPP + MYSQL
 echo ================================================

if not exist vendor\autoload.php (
  echo [1/5] Menginstall dependency Laravel...
  composer install || goto :error
) else (
  echo [1/5] Dependency Laravel sudah tersedia.
)

if not exist .env (
  copy .env.example .env >nul
)

powershell -NoProfile -Command "(Get-Content .env) -replace 'DB_CONNECTION=.*','DB_CONNECTION=mysql' -replace 'DB_HOST=.*','DB_HOST=127.0.0.1' -replace 'DB_PORT=.*','DB_PORT=3306' -replace 'DB_DATABASE=.*','DB_DATABASE=klinik_sehat' -replace 'DB_USERNAME=.*','DB_USERNAME=root' -replace 'DB_PASSWORD=.*','DB_PASSWORD=' | Set-Content .env"

set MYSQL=C:\xampp\mysql\bin\mysql.exe
if not exist "%MYSQL%" (
  echo MySQL XAMPP tidak ditemukan di C:\xampp\mysql\bin\mysql.exe
  echo Pastikan XAMPP terinstall di C:\xampp atau import klinik_sehat.sql melalui phpMyAdmin.
  goto :mysqlerror
)

echo [2/5] Membuat database klinik_sehat...
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS klinik_sehat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || goto :mysqlerror

echo [3/5] Mengimport klinik_sehat.sql...
"%MYSQL%" -u root klinik_sehat < klinik_sehat.sql || goto :mysqlerror

echo [4/5] Membuat APP_KEY...
php artisan key:generate
php artisan optimize:clear

echo [5/5] Menjalankan Laravel...
echo.
echo Login demo:
echo Email    : resepsionis@kliniksihat.id
echo Password : Sehat2026
echo.
php artisan serve
exit /b 0

:error
echo.
echo Composer gagal. Pastikan Composer dan PHP sudah terinstall dan masuk PATH.
pause
exit /b 1

:mysqlerror
echo.
echo Gagal terhubung ke MySQL XAMPP.
echo Pastikan MySQL pada XAMPP sudah dalam kondisi START.
pause
exit /b 1
