@echo off
echo Установка PHP для Windows...
echo.

REM Проверяем, установлен ли уже PHP
where php >nul 2>&1
if %errorlevel% equ 0 (
    echo PHP уже установлен!
    php -v
    pause
    exit /b 0
)

echo PHP не найден в системе.
echo.
echo Варианты установки:
echo 1. Скачать PHP с официального сайта
echo 2. Использовать XAMPP/WAMP
echo 3. Установить через Chocolatey (если установлен)
echo.

set /p choice="Выберите вариант [1-3]: "

if "%choice%"=="1" (
    echo Открываю страницу загрузки PHP...
    start "" "https://windows.php.net/download/"
    echo Скачайте PHP Thread Safe версию и распакуйте в C:\PHP
    echo Затем добавьте C:\PHP в переменную PATH
) else if "%choice%"=="2" (
    echo Открываю страницы загрузки:
    start "" "https://www.apachefriends.org/download.html"
    start "" "https://www.wampserver.com/"
    echo Установите XAMPP или WAMP, затем разместите файлы в папке htdocs
) else if "%choice%"=="3" (
    echo Установка через Chocolatey...
    choco install php -y
    echo PHP установлен!
    php -v
) else (
    echo Неверный выбор
)

echo.
echo После установки PHP запустите сервер командой:
echo php -S localhost:8000
pause