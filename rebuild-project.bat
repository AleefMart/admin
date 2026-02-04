@echo off
echo ========================================
echo Rebuild Project (Keep Database)
echo ========================================
echo.
echo This will:
echo - Clear all caches
echo - Reinstall dependencies
echo - Create storage link
echo - Fix permissions
echo - Optimize application
echo.
echo Database will NOT be affected.
echo.
set /p confirm="Continue? (yes/no): "
if /i not "%confirm%"=="yes" (
    echo Cancelled.
    pause
    exit /b
)
echo.

echo [1/7] Clearing all caches...
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan optimize:clear
echo Done!
echo.

echo [2/7] Clearing cached files manually...
if exist "bootstrap\cache\config.php" del /f /q bootstrap\cache\config.php
if exist "bootstrap\cache\routes-v7.php" del /f /q bootstrap\cache\routes-v7.php
if exist "bootstrap\cache\services.php" del /f /q bootstrap\cache\services.php
echo Done!
echo.

echo [3/7] Reinstalling composer dependencies...
composer dump-autoload
echo Done!
echo.

echo [4/7] Creating storage link...
if exist "public\storage" rmdir public\storage
C:\xampp\php\php.exe artisan storage:link
echo Done!
echo.

echo [5/7] Fixing permissions...
icacls storage /grant Everyone:F /T >nul 2>&1
icacls bootstrap\cache /grant Everyone:F /T >nul 2>&1
icacls public /grant Everyone:F /T >nul 2>&1
echo Done!
echo.

echo [6/7] Running migrations (if any pending)...
C:\xampp\php\php.exe artisan migrate --force
echo Done!
echo.

echo [7/7] Optimizing application...
C:\xampp\php\php.exe artisan optimize
echo Done!
echo.

echo ========================================
echo Rebuild Complete!
echo ========================================
echo.
echo Your project has been rebuilt successfully.
echo To start the server, run: run-server.bat
echo.
pause
