# Cafe Joy VM Deployment Checklist

## Pre-Deployment
- [ ] VM is running Windows Server 2022
- [ ] Administrator access available
- [ ] Internet connection working
- [ ] Application files ready for deployment

## PHP Installation
- [ ] Download PHP 8.2.x Thread Safe (x64)
- [ ] Extract to `C:\PHP\`
- [ ] Rename `php.ini-production` to `php.ini`
- [ ] Configure php.ini with required extensions
- [ ] Create `C:\PHP\tmp` and `C:\PHP\logs` directories
- [ ] Test PHP installation: `C:\PHP\php.exe -v`

## IIS Configuration
- [ ] Enable IIS with required features (CGI, ISAPI, FastCGI)
- [ ] Configure FastCGI for PHP
- [ ] Add PHP handler mapping (*.php → FastCgiModule)
- [ ] Set default documents (index.php, login.php)
- [ ] Test IIS with simple PHP file

## Application Deployment
- [ ] Run `deploy_to_vm.bat` as administrator
- [ ] Verify files copied to `C:\inetpub\wwwroot\store\`
- [ ] Check permissions for IIS_IUSRS
- [ ] Replace `config.php` with `config_vm.php` if needed
- [ ] Test application access at `http://localhost/store`

## Network Configuration
- [ ] Configure Windows Firewall for HTTP (port 80)
- [ ] Get VM IP address with `ipconfig`
- [ ] Test local access: `http://localhost/store`
- [ ] Test external access: `http://[VM-IP]/store`
- [ ] Verify from different client machines

## Application Testing
- [ ] Test login page loads correctly
- [ ] Test admin login (admin@cafejoy.com / admin123)
- [ ] Test user login (markstevienv24@gmail.com / user123)
- [ ] Test product catalog displays
- [ ] Test shopping cart functionality
- [ ] Test admin dashboard
- [ ] Test product management
- [ ] Test user management
- [ ] Test PDF reports (if enabled)

## Security & Performance
- [ ] Change default admin password
- [ ] Verify file permissions are correct
- [ ] Check PHP error logs for issues
- [ ] Test with multiple concurrent users
- [ ] Verify XML files are writable
- [ ] Test image uploads and watermarks

## Backup & Maintenance
- [ ] Create backup of application files
- [ ] Backup XML data files
- [ ] Document all configuration changes
- [ ] Set up regular backup schedule
- [ ] Plan for updates and maintenance

## Troubleshooting
- [ ] Check PHP error logs: `C:\PHP\logs\php_errors.log`
- [ ] Check IIS logs: `C:\inetpub\logs\LogFiles\`
- [ ] Verify FastCGI is running
- [ ] Test with simple PHP file first
- [ ] Check Windows Event Viewer for errors

## Post-Deployment
- [ ] Application accessible from VM browser
- [ ] Application accessible from external clients
- [ ] All core features working
- [ ] Performance acceptable
- [ ] Security measures in place
- [ ] Documentation updated
