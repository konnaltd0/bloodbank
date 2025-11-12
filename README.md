# KUES Blood Bank Management System

A comprehensive web-based blood bank management system developed for the Khulna University Economics Society (KUES). This platform facilitates blood donation, blood request management, and blood inventory tracking.

## 🩸 Features

### For Donors
- **User Registration & Authentication**: Secure donor registration with comprehensive validation
- **Personal Dashboard**: View donation history, eligibility status, and matching blood requests
- **Profile Management**: Update personal information and medical history
- **Blood Request Responses**: Accept or decline blood donation requests
- **Email Notifications**: Receive automated notifications for matching blood requests

### For Patients/Requesters
- **Blood Request Submission**: Submit detailed blood requests with urgency levels
- **Request Tracking**: Monitor the status of blood requests
- **Direct Contact**: Connect directly with willing donors

### For Public
- **Blood Inventory**: View available donors by blood type and location
- **Active Requests**: Browse current blood requests
- **Donor Registration**: Easy signup process for new donors

### Administrative Features
- **Donor Management**: Track donor eligibility and donation history
- **Request Management**: Monitor and manage blood requests
- **Email System**: Automated notifications to eligible donors
- **Reporting**: Comprehensive statistics and analytics

## 🎨 Design & Branding

### Color Scheme
- **Navy Blue** (#1B2D5F): Primary brand color
- **Bright Orange** (#FF9F1C): Accent and call-to-action color
- **Lime Green** (#A4D65E): Success states and positive actions
- **White** (#FFFFFF): Background and text contrast

### Design Elements
- Modern card-based layouts
- Responsive design for all devices
- Geometric curves and modern typography
- Blood type indicators with visual appeal
- Status badges and progress indicators

## 🛠 Technical Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Styling**: Custom CSS with CSS Grid and Flexbox
- **Icons**: Font Awesome 6.0
- **Email**: PHP Mail (configurable for SMTP)

## 📋 Requirements

### System Requirements
- **Web Server**: Apache 2.4+ or Nginx
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Extensions**: PDO, PDO_MySQL, OpenSSL, mbstring

### Recommended Environment
- **XAMPP**: For local development
- **PHP Memory Limit**: 128MB or higher
- **Max Execution Time**: 30 seconds or higher

## 🚀 Installation Guide

### Step 1: Download and Setup
1. Download or clone the project files
2. Place the `KUES_BLOOD_BANK` folder in your web server directory
   - For XAMPP: `C:\xampp\htdocs\KUES_BLOOD_BANK`
   - For Linux: `/var/www/html/KUES_BLOOD_BANK`

### Step 2: Database Setup
1. Start your MySQL server
2. Open phpMyAdmin or MySQL command line
3. Import the database schema:
   ```sql
   mysql -u root -p < database/kues_blood_bank.sql
   ```
   Or import `database/kues_blood_bank.sql` through phpMyAdmin

### Step 3: Configuration
1. Open `config/database.php`
2. Update database credentials if needed:
   ```php
   private $host = 'localhost';
   private $db_name = 'kues_blood_bank';
   private $username = 'root';
   private $password = '';
   ```

### Step 4: Email Configuration (Optional)
1. Update email settings in `config/database.php`:
   ```php
   define('SMTP_HOST', 'your-smtp-host');
   define('SMTP_USERNAME', 'your-email@domain.com');
   define('SMTP_PASSWORD', 'your-app-password');
   ```

### Step 5: File Permissions
Ensure the following directories are writable:
- `logs/` (for activity logging)
- `uploads/` (if file uploads are implemented)

### Step 6: Access the Application
1. Start your web server
2. Navigate to: `http://localhost/KUES_BLOOD_BANK`
3. The homepage should load successfully

## 👤 Default Admin Account

- **Username**: admin
- **Email**: admin@kues.ac.bd
- **Password**: admin123

**⚠️ Important**: Change the default admin password immediately after installation.

## 📖 User Guide

### For New Donors
1. Click "Become a Donor" on the homepage
2. Fill out the comprehensive registration form
3. Verify your email address (if email verification is enabled)
4. Log in to access your dashboard
5. Keep your profile updated for better matching

### For Blood Requests
1. Click "Request Blood" on the homepage
2. Fill out the detailed request form
3. Eligible donors will be notified automatically
4. Donors will contact you directly on the provided number

### For Donors Responding to Requests
1. Check your email for blood request notifications
2. Log in to your dashboard to see matching requests
3. Click "Respond" to accept or decline requests
4. If accepted, coordinate with the patient's contact person

## 🔧 Configuration Options

### Donation Criteria
Edit these constants in `config/database.php`:
```php
define('MIN_AGE', 18);              // Minimum donor age
define('MAX_AGE', 45);              // Maximum donor age
define('MIN_WEIGHT', 50);           // Minimum weight in kg
define('DONATION_INTERVAL_DAYS', 90); // Days between donations
```

### Site Settings
```php
define('SITE_URL', 'http://localhost/KUES_BLOOD_BANK');
define('SITE_NAME', 'KUES Blood Bank');
define('ORGANIZATION_NAME', 'Khulna University Economics Society');
```

## 🔒 Security Features

- **Password Hashing**: Uses PHP's `password_hash()` function
- **Input Sanitization**: All user inputs are sanitized
- **SQL Injection Prevention**: Uses prepared statements
- **Session Management**: Secure session handling
- **CSRF Protection**: Forms include CSRF tokens (recommended to implement)
- **Data Validation**: Client-side and server-side validation

## 📊 Database Schema

### Main Tables
- **donors**: Donor information and eligibility data
- **blood_requests**: Blood request details and status
- **donation_responses**: Donor responses to requests
- **donation_history**: Historical donation records
- **email_notifications**: Email notification logs
- **admin_users**: Administrative user accounts

## 🎯 Blood Type Compatibility

The system automatically handles blood type compatibility:
- **O-**: Universal donor (can donate to all)
- **AB+**: Universal recipient (can receive from all)
- **A+**: Can donate to A+, AB+
- **A-**: Can donate to A+, A-, AB+, AB-
- And so on...

## 📱 Mobile Responsiveness

The system is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- All modern browsers

## 🔄 Maintenance

### Regular Tasks
1. **Database Backup**: Regular backups of the MySQL database
2. **Log Monitoring**: Check `logs/activity.log` for system activity
3. **Email Queue**: Monitor email notification success rates
4. **User Management**: Review and manage donor accounts

### Updates
1. Always backup the database before updates
2. Test updates in a staging environment first
3. Update configuration files as needed

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Check MySQL server is running
- Verify database credentials in `config/database.php`
- Ensure database exists and is accessible

**Email Not Sending**
- Check SMTP configuration
- Verify email credentials
- Check server email capabilities

**Permission Denied Errors**
- Ensure proper file permissions
- Check web server user permissions
- Verify directory ownership

**Page Not Loading**
- Check web server is running
- Verify file paths and URLs
- Check for PHP syntax errors in logs

## 📞 Support

For technical support or questions:
- **Email**: info@kues.ac.bd
- **Phone**: +880-41-720311
- **Address**: Economic Discipline, Khulna University, Khulna-9208, Bangladesh

## 📄 License

This project is developed for the Khulna University Economics Society (KUES) and is intended for educational and humanitarian purposes.

## 🤝 Contributing

To contribute to this project:
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📝 Changelog

### Version 1.0.0 (Initial Release)
- Complete donor registration and authentication system
- Blood request submission and management
- Email notification system
- Responsive web design with KUES branding
- Blood inventory tracking
- Donor dashboard and profile management
- Administrative features
- Security implementations

---

**Developed with ❤️ for the Khulna University Economics Society (KUES)**

*Saving lives through community support and technology*
