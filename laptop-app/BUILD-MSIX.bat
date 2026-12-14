@echo off
REM ============================================================
REM  NEX EDU Student - Microsoft Store (MSIX/AppX) Build Helper
REM ============================================================
REM 1) Replace the two values below from Partner Center:
REM    - Identity Name
REM    - Publisher (CN=...)
REM 2) Run this file to build Store package.

set IDENTITY_NAME=EasyConect.NEXEduClasses
set PUBLISHER=CN=AAA74E2D-13AC-4CA4-A288-95F67A8F0337

cd /d "%~dp0"
set CSC_IDENTITY_AUTO_DISCOVERY=false
set APPX_IDENTITY_NAME=%IDENTITY_NAME%
set APPX_PUBLISHER=%PUBLISHER%

npm install
npm run build:msix -- --config.appx.identityName=%APPX_IDENTITY_NAME% --config.appx.publisher=%APPX_PUBLISHER%

echo.
echo Build completed. Check dist folder for .appx/.msixupload package.
pause
