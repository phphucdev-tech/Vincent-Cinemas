@echo off
title Vincent Cinemas - Realtime Server (Node.js)

:CHECK_NODE
echo Kiem tra Node.js...
node -v >nul 2>&1
if %errorlevel% neq 0 (
    echo Khong tim thay Node.js.
    echo Vui long cai dat tai: https://nodejs.org/
    pause
    exit /b
)

cls
:MENU
echo ==========================================
echo      VINCENT CINEMAS - REALTIME SERVER     
echo ==========================================
echo 1. Chay server (server.js)
echo 2. Khoi dong lai server
echo 3. Kiem tra trang thai server
echo 4. Tat server
echo 5. Thoat
echo ------------------------------------------
set /p choice= Lua chon: 

if "%choice%"=="1" goto START
if "%choice%"=="2" goto RESTART
if "%choice%"=="3" goto STATUS
if "%choice%"=="4" goto STOP
if "%choice%"=="5" exit

echo Lua chon khong hop le.
pause
cls
goto MENU

:START
echo Dang khoi dong server...
start "VincentCinemas Node Server" cmd /c "node server.js"
echo Server da chay.
pause
cls
goto MENU

:RESTART
echo Dang tat server cu...
taskkill /IM node.exe /F >nul 2>&1
echo Dang khoi dong lai...
start "VincentCinemas Node Server" cmd /c "node server.js"
echo Server da khoi dong lai thanh cong.
pause
cls
goto MENU

:STATUS
echo Kiem tra tien trinh Node.js...
tasklist | find "node.exe" >nul
if %errorlevel%==0 (
    echo Server dang chay.
) else (
    echo Server dang tat.
)
pause
cls
goto MENU

:STOP
echo Dang tat server...
taskkill /IM node.exe /F >nul 2>&1
echo Da tat server.
pause
cls
goto MENU
