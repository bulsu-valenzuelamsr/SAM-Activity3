# Cafe Joy VM Deployment Guide

## Overview
This guide will help you deploy the Cafe Joy PHP application to an Oracle Virtual Machine running Windows Server 2022 with IIS.

## Prerequisites
- Oracle Virtual Machine with Windows Server 2022
- Administrator access to the VM
- Internet connection for downloading PHP and dependencies

## Step 1: Install PHP

### 1.1 Download PHP
1. Download PHP 8.2.x Thread Safe (x64) from https://windows.php.net/download/
2. Extract to `C:\PHP\`
3. Rename `php.ini-production` to `php.ini` in the PHP directory

### 1.2 Configure PHP
Edit `C:\PHP\php.ini` and make these changes:

```ini
; Enable extensions
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=xml
extension=zip

; Session settings
session.save_path = "C:\PHP\tmp"
session.cookie_httponly = 1
session.use_only_cookies = 1

; File uploads
file_uploads = On
upload_max_filesize = 10M
max_file_uploads = 20

; Memory and execution
memory_limit = 256M
max_execution_time = 300
max_input_time = 300

; Error reporting (for development)
display_errors = On
log_errors = On
error_log = "C:\PHP\logs\php_errors.log"
```

### 1.3 Create Required Directories
```cmd
mkdir C:\PHP\tmp
mkdir C:\PHP\logs
```

## Step 2: Install IIS with FastCGI

### 2.1 Enable IIS Features
1. Open Server Manager
2. Go to "Add Roles and Features"
3. Select "Web Server (IIS)"
4. Enable these features:
   - CGI
   - ISAPI Extensions
   - ISAPI Filters
   - FastCGI

### 2.2 Configure FastCGI
1. Open IIS Manager
2. Select your server in the left panel
3. Double-click "FastCGI Settings"
4. Click "Add Application"
5. Configure:
   - **Full Path**: `C:\PHP\php-cgi.exe`
   - **Arguments**: (leave empty)
   - **Max Instances**: 4
   - **Instance MaxRequests**: 10000

## Step 3: Configure IIS for PHP

### 3.1 Add Handler Mapping
1. In IIS Manager, select your site
2. Double-click "Handler Mappings"
3. Click "Add Module Mapping"
4. Configure:
   - **Request Path**: `*.php`
   - **Module**: FastCgiModule
   - **Executable**: `C:\PHP\php-cgi.exe`
   - **Name**: PHP_via_FastCGI

### 3.2 Set Default Document
1. In IIS Manager, select your site
2. Double-click "Default Document"
3. Add `index.php` and move it to the top
4. Add `login.php` as a fallback

## Step 4: Deploy Application Files

### 4.1 Create Application Directory
```cmd
mkdir C:\inetpub\wwwroot\store
```

### 4.2 Copy Application Files
Copy all files from your local `C:\xampp\htdocs\store\` to `C:\inetpub\wwwroot\store\`

### 4.3 Set Permissions
```cmd
icacls "C:\inetpub\wwwroot\store" /grant "IIS_IUSRS:(OI)(CI)F"
icacls "C:\inetpub\wwwroot\store\xml" /grant "IIS_IUSRS:(OI)(CI)F"
icacls "C:\inetpub\wwwroot\store\assets\images" /grant "IIS_IUSRS:(OI)(CI)F"
icacls "C:\inetpub\wwwroot\store\temp" /grant "IIS_IUSRS:(OI)(CI)F"
```

## Step 5: Configure Network Access

### 5.1 Configure Windows Firewall
1. Open Windows Defender Firewall
2. Click "Allow an app or feature through Windows Defender Firewall"
3. Enable "World Wide Web Services (HTTP)" for both Private and Public

### 5.2 Configure IIS Binding
1. In IIS Manager, select your site
2. Click "Bindings" in the Actions panel
3. Add binding:
   - **Type**: http
   - **IP Address**: All Unassigned
   - **Port**: 80
   - **Host name**: (leave empty)

### 5.3 Get VM IP Address
```cmd
ipconfig
```
Note the IPv4 address (e.g., 192.168.1.100)

## Step 6: Test Application

### 6.1 Local Testing
1. Open browser on VM
2. Navigate to `http://localhost/store`
3. Test login with:
   - **Admin**: admin@cafejoy.com / admin123
   - **User**: markstevienv24@gmail.com / user123

### 6.2 External Testing
1. From another machine on the same network
2. Navigate to `http://[VM-IP]/store`
3. Test all functionality

## Step 7: Environment Configuration

The application automatically detects the environment:
- **Local/VM**: Email disabled, PDF export disabled
- **Production**: Email enabled, PDF export enabled

## Troubleshooting

### Common Issues

1. **PHP not executing**
   - Check FastCGI configuration
   - Verify handler mapping
   - Check PHP error logs

2. **Permission errors**
   - Ensure IIS_IUSRS has full access to application directory
   - Check XML file permissions

3. **Network access issues**
   - Verify firewall settings
   - Check IIS binding configuration
   - Ensure VM network adapter is properly configured

### Log Files
- PHP Errors: `C:\PHP\logs\php_errors.log`
- IIS Logs: `C:\inetpub\logs\LogFiles\`

## Security Considerations

1. **Change default passwords** for admin accounts
2. **Enable HTTPS** for production use
3. **Regular backups** of XML data files
4. **Update PHP** regularly for security patches

## Performance Optimization

1. **Enable OPcache** in php.ini:
   ```ini
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.max_accelerated_files=4000
   ```

2. **Configure IIS compression** for static files
3. **Set appropriate FastCGI limits** based on expected load

## Backup Strategy

1. **Application files**: Copy entire application directory
2. **XML data**: Backup `xml/` folder regularly
3. **Configuration**: Document all custom settings

## Support

For issues with this deployment:
1. Check PHP and IIS error logs
2. Verify all configuration steps
3. Test with a simple PHP file first
4. Ensure all dependencies are installed
