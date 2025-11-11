@echo off
echo Fixing permissions for Cafe Joy application...
echo ===========================================

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% == 0 (
    echo Running as administrator - OK
) else (
    echo ERROR: This script must be run as administrator
    pause
    exit /b 1
)

REM Set application paths
set APP_PATH=C:\inetpub\wwwroot\store
set XML_PATH=%APP_PATH%\xml
set IMAGES_PATH=%APP_PATH%\assets\images
set TEMP_PATH=%APP_PATH%\temp

echo Setting permissions for application directory...
icacls "%APP_PATH%" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "%APP_PATH%" /grant "IUSR:(OI)(CI)F" /T

echo Setting permissions for XML directory...
icacls "%XML_PATH%" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "%XML_PATH%" /grant "IUSR:(OI)(CI)F" /T

echo Setting permissions for images directory...
icacls "%IMAGES_PATH%" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "%IMAGES_PATH%" /grant "IUSR:(OI)(CI)F" /T

echo Creating temp directory if needed...
if not exist "%TEMP_PATH%" mkdir "%TEMP_PATH%"
icacls "%TEMP_PATH%" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "%TEMP_PATH%" /grant "IUSR:(OI)(CI)F" /T

echo Setting permissions for XML files...
icacls "%XML_PATH%\users.xml" /grant "IIS_IUSRS:F"
icacls "%XML_PATH%\users.xml" /grant "IUSR:F"
icacls "%XML_PATH%\products.xml" /grant "IIS_IUSRS:F"
icacls "%XML_PATH%\products.xml" /grant "IUSR:F"
icacls "%XML_PATH%\categories.xml" /grant "IIS_IUSRS:F"
icacls "%XML_PATH%\categories.xml" /grant "IUSR:F"
icacls "%XML_PATH%\orders.xml" /grant "IIS_IUSRS:F"
icacls "%XML_PATH%\orders.xml" /grant "IUSR:F"
icacls "%XML_PATH%\payments.xml" /grant "IIS_IUSRS:F"
icacls "%XML_PATH%\payments.xml" /grant "IUSR:F"

echo.
echo ===========================================
echo Permissions fixed successfully!
echo ===========================================
echo.
echo Next steps:
echo 1. Replace config.php with config_clean.php
echo 2. Test the application at http://localhost/store
echo 3. Test external access at http://[VM-IP]/store
echo.
pause
