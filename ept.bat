@echo off
setlocal EnableExtensions EnableDelayedExpansion
cls

set "OUTPUT=VincentCinemas_structure.txt"
set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"

rem ====== các thư mục cần bỏ ======
set "EX1=%ROOT%\public\assets\bootstrap"
set "EX2=%ROOT%\public\assets\bootstrap-icons"
set "EX3=%ROOT%\public\assets\boxicon"
set "EX4=%ROOT%\public\assets\chart.js-4.5.1"

(
  echo ==============================================
  echo   BÁO CÁO CẤU TRÚC DỰ ÁN VIN-CINE
  echo   Máy tính: %COMPUTERNAME%
  echo   Người dùng: %USERNAME%
  echo   Gốc: %ROOT%
  echo ==============================================
  echo.
) > "%OUTPUT%"

call :ListTree "%ROOT%" 0

echo.
echo ✅ Hoàn tất. Kết quả lưu tại "%OUTPUT%"
pause >nul
exit /b


:ListTree
setlocal EnableDelayedExpansion
set "DIR=%~1"
set /a LV=%~2

pushd "!DIR!" >nul 2>&1 || (endlocal & exit /b)

set "IND="
for /L %%I in (1,1,!LV!) do set "IND=!IND!  "

>> "%OUTPUT%" echo !IND![%~nx1]

for /d %%D in (*) do (
    set "CUR=%%~fD"
    set "SKIP=0"
    if /I "!CUR!"=="%EX1%" set "SKIP=1"
    if /I "!CUR!"=="%EX2%" set "SKIP=1"
    if /I "!CUR!"=="%EX3%" set "SKIP=1"
    if /I "!CUR!"=="%EX4%" set "SKIP=1"

    if "!SKIP!"=="1" (
        >> "%OUTPUT%" echo !IND!  [Bỏ qua %%~nxD]
    ) else (
        set /a NEXTLV=!LV!+1
        call :ListTree "%%~fD" !NEXTLV!
    )
)

for %%F in (*) do if not exist "%%~fF\" (
    >> "%OUTPUT%" echo !IND!  %%~nxF
)

popd >nul
endlocal
exit /b
