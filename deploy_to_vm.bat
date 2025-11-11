@echo off
echo Cafe Joy VM Deployment Script
echo =============================

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% == 0 (
    echo Running as administrator - OK
) else (
    echo ERROR: This script must be run as administrator
    pause
    exit /b 1
)

REM Create application directory
echo Creating application directory...
if not exist "C:\inetpub\wwwroot\store" mkdir "C:\inetpub\wwwroot\store"

REM Copy application files
echo Copying application files...
xcopy /E /I /Y "%~dp0*" "C:\inetpub\wwwroot\store\"

REM Set permissions for IIS
echo Setting permissions...
icacls "C:\inetpub\wwwroot\store" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "C:\inetpub\wwwroot\store\xml" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "C:\inetpub\wwwroot\store\assets\images" /grant "IIS_IUSRS:(OI)(CI)F" /T
icacls "C:\inetpub\wwwroot\store\temp" /grant "IIS_IUSRS:(OI)(CI)F" /T

REM Create temp directory if it doesn't exist
if not exist "C:\inetpub\wwwroot\store\temp" mkdir "C:\inetpub\wwwroot\store\temp"

REM Configure Windows Firewall
echo Configuring Windows Firewall...
netsh advfirewall firewall add rule name="HTTP" dir=in action=allow protocol=TCP localport=80

REM Get IP address
echo Getting VM IP address...
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4 Address"') do (
    set IP=%%a
    goto :found
)
:found
set IP=%IP: =%

echo.
echo =============================
echo Deployment Complete!
echo =============================
echo Application URL: http://localhost/store
echo External URL: http://%IP%/store
echo.
echo Test accounts:
echo - Admin: admin@cafejoy.com / admin123
echo - User: markstevienv24@gmail.com / user123
echo.
echo Next steps:
echo 1. Install PHP 8.2.x to C:\PHP\
echo 2. Configure IIS with FastCGI
echo 3. Test the application
echo.
pause
