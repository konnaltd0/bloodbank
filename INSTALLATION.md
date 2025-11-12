# KUES Blood Bank - Installation Guide

This guide will help you install and set up the KUES Blood Bank Management System on your local or production environment.

## 📋 Prerequisites

Before installing, ensure you have:

### Required Software
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: Version 7.4 or higher (8.0+ recommended)
- **MySQL**: Version 5.7 or higher (8.0+ recommended)
- **Composer**: For dependency management (optional)

### PHP Extensions
Ensure these PHP extensions are enabled:
- `pdo`
- `pdo_mysql`
- `mysqli`
- `openssl`
- `mbstring`
- `curl`
- `json`
- `session`

### Recommended Tools
- **XAMPP**: For local development (includes Apache, PHP, MySQL)
- **phpMyAdmin**: For database management
- **Git**: For version control

## 🚀 Installation Steps

### Step 1: Download the Project

#### Option A: Direct Download
1. Download the project files
2. Extract to your web server directory

#### Option B: Git Clone (if available)
```bash
git clone [repository-url] KUES_BLOOD_BANK
cd KUES_BLOOD_BANK
```

### Step 2: Directory Setup

#### For XAMPP (Windows)
```
C:\xampp\htdocs\KUES_BLOOD_BANK\
```

#### For LAMP (Linux)
```
/var/www/html/KUES_BLOOD_BANK/
```

#### For MAMP (macOS)
```
/Applications/MAMP/htdocs/KUES_BLOOD_BANK/
```

### Step 3: Database Setup

#### Method 1: Using phpMyAdmin
1. Open phpMyAdmin in your browser
2. Click "New" to create a new database
3. Name it `kues_blood_bank`
4. Select the database
5. Click "Import" tab
6. Choose file: `database/kues_blood_bank.sql`
7. Click "Go" to import

#### Method 2: Using MySQL Command Line
```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE kues_blood_bank;

# Exit MySQL
exit

# Import the schema
mysql -u root -p kues_blood_bank < database/kues_blood_bank.sql
```

#### Method 3: Using MySQL Workbench
1. Open MySQL Workbench
2. Connect to your MySQL server
3. Create new schema: `kues_blood_bank`
4. Use "Data Import/Restore" feature
5. Import from `database/kues_blood_bank.sql`

### Step 4: Configuration

#### Database Configuration
1. Open `config/database.php`
2. Update the database settings:

```php
<?php
class Database {
    private $host = 'localhost';        // Your MySQL host
    private $db_name = 'kues_blood_bank'; // Database name
    private $username = 'root';         // Your MySQL username
    private $password = '';             // Your MySQL password
    // ... rest of the configuration
}
?>
```

#### Site Configuration
Update these constants in `config/database.php`:

```php
// Site URL (update to match your setup)
define('SITE_URL', 'http://localhost/KUES_BLOOD_BANK');

// For production, use your actual domain:
// define('SITE_URL', 'https://yourdomain.com');

// Email configuration (optional)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('FROM_EMAIL', 'noreply@kues.ac.bd');
define('FROM_NAME', 'KUES Blood Bank');
```

### Step 5: File Permissions

#### For Linux/macOS
```bash
# Navigate to project directory
cd /path/to/KUES_BLOOD_BANK

# Set proper permissions
chmod 755 .
chmod -R 755 assets/
chmod -R 755 includes/
chmod -R 755 config/

# Create and set permissions for logs directory
mkdir -p logs
chmod 777 logs

# If you have uploads directory
mkdir -p uploads
chmod 777 uploads
```

#### For Windows (XAMPP)
- Usually no special permissions needed
- Ensure the web server can read/write to the project directory

### Step 6: Test Installation

1. Start your web server and MySQL
2. Open your browser
3. Navigate to: `http://localhost/KUES_BLOOD_BANK`
4. You should see the homepage

#### Verify Database Connection
- If you see the homepage with statistics, the database connection is working
- If you see errors, check your database configuration

### Step 7: Admin Account Setup

The system comes with a default admin account:
- **Username**: admin
- **Email**: admin@kues.ac.bd
- **Password**: admin123

**⚠️ IMPORTANT**: Change this password immediately after installation!

## 🔧 Advanced Configuration

### Email Setup (Production)

#### Using Gmail SMTP
1. Enable 2-factor authentication on your Gmail account
2. Generate an "App Password"
3. Update configuration:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-gmail@gmail.com');
define('SMTP_PASSWORD', 'your-16-digit-app-password');
```

#### Using Other SMTP Providers
```php
// For Outlook/Hotmail
define('SMTP_HOST', 'smtp-mail.outlook.com');
define('SMTP_PORT', 587);

// For Yahoo
define('SMTP_HOST', 'smtp.mail.yahoo.com');
define('SMTP_PORT', 587);

// For custom SMTP
define('SMTP_HOST', 'mail.yourdomain.com');
define('SMTP_PORT', 587); // or 465 for SSL
```

### SSL/HTTPS Setup (Production)

1. Obtain SSL certificate
2. Configure your web server for HTTPS
3. Update `SITE_URL` in configuration:
```php
define('SITE_URL', 'https://yourdomain.com');
```

### Performance Optimization

#### PHP Configuration
Add to `.htaccess` or `php.ini`:
```ini
# Increase memory limit
memory_limit = 256M

# Increase execution time
max_execution_time = 60

# Enable OPcache (if available)
opcache.enable=1
opcache.memory_consumption=128
```

#### Database Optimization
```sql
-- Add indexes for better performance (already included in schema)
-- Monitor slow queries
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;
```

## 🔍 Verification Checklist

After installation, verify these features work:

### ✅ Basic Functionality
- [ ] Homepage loads without errors
- [ ] Statistics display correctly
- [ ] Navigation menu works
- [ ] Responsive design on mobile

### ✅ User Registration
- [ ] Registration form loads
- [ ] Form validation works
- [ ] New users can register successfully
- [ ] Login system works

### ✅ Blood Requests
- [ ] Blood request form loads
- [ ] Requests can be submitted
- [ ] Requests appear in listings
- [ ] Email notifications work (if configured)

### ✅ Donor Features
- [ ] Donor dashboard loads
- [ ] Profile editing works
- [ ] Blood request responses work
- [ ] Donation history displays

### ✅ Public Features
- [ ] Blood inventory displays
- [ ] Blood requests listing works
- [ ] Search and filters function

## 🐛 Troubleshooting

### Common Issues and Solutions

#### "Database connection failed"
**Cause**: Incorrect database credentials or MySQL not running
**Solution**:
1. Check MySQL is running
2. Verify credentials in `config/database.php`
3. Test database connection manually

#### "Page not found" or 404 errors
**Cause**: Incorrect web server configuration or file paths
**Solution**:
1. Check web server is running
2. Verify project is in correct directory
3. Check file permissions
4. Ensure mod_rewrite is enabled (Apache)

#### "Permission denied" errors
**Cause**: Incorrect file permissions
**Solution**:
```bash
# Linux/macOS
chmod -R 755 /path/to/KUES_BLOOD_BANK
chmod -R 777 /path/to/KUES_BLOOD_BANK/logs

# Windows: Run as administrator or check folder permissions
```

#### Email notifications not working
**Cause**: Email configuration issues
**Solution**:
1. Check SMTP settings
2. Verify email credentials
3. Test with a simple PHP mail script
4. Check server email capabilities

#### Blank page or white screen
**Cause**: PHP errors
**Solution**:
1. Enable error reporting:
```php
// Add to top of index.php temporarily
error_reporting(E_ALL);
ini_set('display_errors', 1);
```
2. Check PHP error logs
3. Fix any syntax errors

#### CSS/JS not loading
**Cause**: Incorrect file paths or permissions
**Solution**:
1. Check file paths in HTML
2. Verify files exist in `assets/` directory
3. Check web server can serve static files

### Getting Help

If you encounter issues:

1. **Check the logs**: Look in `logs/activity.log` for application logs
2. **PHP Error Logs**: Check your web server's PHP error logs
3. **MySQL Logs**: Check MySQL error logs if database issues persist
4. **Browser Console**: Check for JavaScript errors in browser console

### Support Contacts

- **Technical Support**: info@kues.ac.bd
- **Phone**: +880-41-720311
- **Address**: Economic Discipline, Khulna University, Khulna-9208, Bangladesh

## 🚀 Production Deployment

### Security Checklist for Production

- [ ] Change default admin password
- [ ] Use HTTPS (SSL certificate)
- [ ] Set strong database passwords
- [ ] Disable PHP error display
- [ ] Enable PHP OPcache
- [ ] Set up regular database backups
- [ ] Configure firewall rules
- [ ] Update file permissions appropriately
- [ ] Remove development files/comments

### Backup Strategy

#### Database Backup
```bash
# Daily backup script
mysqldump -u username -p kues_blood_bank > backup_$(date +%Y%m%d).sql
```

#### File Backup
```bash
# Backup entire application
tar -czf kues_backup_$(date +%Y%m%d).tar.gz /path/to/KUES_BLOOD_BANK
```

### Monitoring

Set up monitoring for:
- Database performance
- Email delivery rates
- User registration trends
- System resource usage
- Error rates

---

**Installation Complete! 🎉**

Your KUES Blood Bank Management System should now be ready to use. Remember to test all features thoroughly before going live with the system.

For ongoing maintenance and updates, refer to the main README.md file.
