# PowerShell script to fix permissions for Cafe Joy on VM
# Run this as Administrator on the VM

Write-Host "Fixing permissions for Cafe Joy application..." -ForegroundColor Green

# Set execution policy if needed
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser -Force

# Get the application path
$appPath = "C:\inetpub\wwwroot\store"
$xmlPath = "$appPath\xml"
$imagesPath = "$appPath\assets\images"
$tempPath = "$appPath\temp"

Write-Host "Setting permissions for application directory..." -ForegroundColor Yellow

# Set full control for IIS_IUSRS on the entire application directory
icacls $appPath /grant "IIS_IUSRS:(OI)(CI)F" /T

# Specifically set permissions for XML directory (critical for data storage)
icacls $xmlPath /grant "IIS_IUSRS:(OI)(CI)F" /T

# Set permissions for images directory
icacls $imagesPath /grant "IIS_IUSRS:(OI)(CI)F" /T

# Create temp directory if it doesn't exist and set permissions
if (!(Test-Path $tempPath)) {
    New-Item -ItemType Directory -Path $tempPath -Force
}
icacls $tempPath /grant "IIS_IUSRS:(OI)(CI)F" /T

# Set permissions for specific XML files
$xmlFiles = @("users.xml", "products.xml", "categories.xml", "orders.xml", "payments.xml")
foreach ($file in $xmlFiles) {
    $filePath = "$xmlPath\$file"
    if (Test-Path $filePath) {
        icacls $filePath /grant "IIS_IUSRS:F"
        Write-Host "Set permissions for $file" -ForegroundColor Cyan
    }
}

# Also grant permissions to IUSR (Internet User Account)
icacls $appPath /grant "IUSR:(OI)(CI)F" /T
icacls $xmlPath /grant "IUSR:(OI)(CI)F" /T
icacls $imagesPath /grant "IUSR:(OI)(CI)F" /T
icacls $tempPath /grant "IUSR:(OI)(CI)F" /T

Write-Host "Permissions fixed successfully!" -ForegroundColor Green
Write-Host "Application should now work properly." -ForegroundColor Green

# Test if the application directory is accessible
if (Test-Path $appPath) {
    Write-Host "Application directory found: $appPath" -ForegroundColor Green
} else {
    Write-Host "ERROR: Application directory not found at $appPath" -ForegroundColor Red
}

# Test XML directory
if (Test-Path $xmlPath) {
    Write-Host "XML directory found: $xmlPath" -ForegroundColor Green
} else {
    Write-Host "ERROR: XML directory not found at $xmlPath" -ForegroundColor Red
}

Write-Host "`nNext steps:" -ForegroundColor Yellow
Write-Host "1. Replace config.php with config_clean.php" -ForegroundColor White
Write-Host "2. Test the application at http://localhost/store" -ForegroundColor White
Write-Host "3. Test external access at http://[VM-IP]/store" -ForegroundColor White
