@echo off
cd /d "%~dp0"
if exist "C:\wamp64\bin\php\php8.3.28\php.exe" (
    "C:\wamp64\bin\php\php8.3.28\php.exe" artisan serve --host=0.0.0.0 --port=8000
) else (
    php artisan serve --host=0.0.0.0 --port=8000
)
