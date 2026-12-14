@echo off
REM ============================================================
REM  NEX EDU Student App - Build Script
REM  Run this once to install dependencies and build the installer.
REM  Requirements: Node.js 18+ must be installed.
REM  Download Node.js: https://nodejs.org
REM ============================================================

echo.
echo ============================================================
echo   NEX EDU Student App Builder
echo ============================================================
echo.

REM Check Node.js
where node >nul 2>&1
IF %ERRORLEVEL% NEQ 0 (
    echo ERROR: Node.js is not installed.
    echo Download it from: https://nodejs.org
    pause
    exit /b 1
)

echo [1/3] Installing dependencies...
call npm install
IF %ERRORLEVEL% NEQ 0 (
    echo ERROR: npm install failed.
    pause
    exit /b 1
)

echo.
echo [2/3] Building Windows installer...
call npm run build
IF %ERRORLEVEL% NEQ 0 (
    echo ERROR: Build failed.
    pause
    exit /b 1
)

echo.
echo [3/3] Done!
echo.
echo  Installer is in the "dist" folder.
echo  Share "NEX EDU Student Setup 1.0.0.exe" with students.
echo.
pause
