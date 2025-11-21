@echo off
chcp 65001 >nul
setlocal ENABLEDELAYEDEXPANSION
cls

:: ====== EXPORT FOLDER STRUCTURE OF VINCINE ======
cd /d "%~dp0"
set "OUTPUT=VincentCinemas_structure.txt"

echo.
echo Scanning VincentCinemas project folder structure...
echo (Saving to: %OUTPUT%)
echo.

(
    echo ==============================================
    echo   VINCINE PROJECT STRUCTURE EXPORT
    echo   Time: %date% %time%
    echo   Computer: %COMPUTERNAME%
    echo   User: %USERNAME%
    echo ==============================================
    echo.
) > "%OUTPUT%"

:: Export folder structure (TREE supports Unicode)
tree /f /a >> "%OUTPUT%"

echo Done! Structure saved to "%OUTPUT%".
pause >nul
endlocal
