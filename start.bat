@echo off
chcp 65001 >nul
title Samarqand Darvoza
set "X="
if exist "C:\xampp\php\php.exe" set "X=C:\xampp"
if exist "D:\xampp\php\php.exe" set "X=D:\xampp"
if exist "E:\xampp\php\php.exe" set "X=E:\xampp"
if "%X%"=="" (
  echo XAMPP topilmadi. Avval XAMPP ni o'rnating: https://www.apachefriends.org
  pause
  exit /b
)
tasklist | find /i "mysqld.exe" >nul || start "MySQL" /min "%X%\mysql\bin\mysqld.exe" --defaults-file="%X%\mysql\bin\my.ini" --standalone
echo MySQL ishga tushmoqda...
timeout /t 6 >nul
start "" cmd /c "timeout /t 2 >nul & start http://localhost:8000/"
echo Sayt: http://localhost:8000/  (to'xtatish uchun shu oynani yoping)
cd /d "%~dp0"
"%X%\php\php.exe" -S localhost:8000
pause
