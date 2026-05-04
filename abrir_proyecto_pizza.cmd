@echo off
set "PHP_EXE=C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"

if not exist "%PHP_EXE%" (
    echo No se encontro PHP en: %PHP_EXE%
    pause
    exit /b 1
)

cd /d "%~dp0"
echo Iniciando servidor en http://127.0.0.1:8000/index.php
"%PHP_EXE%" -S 127.0.0.1:8000 -t "%CD%"
