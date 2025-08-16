# Welfare Association Management System

A comprehensive, modern web-based management system designed specifically for welfare associations to digitize and streamline their operations.

## 🌟 Features

### Core Modules
- **Dashboard** - System overview with real-time statistics and activity feeds
- **Members Management** - Complete member lifecycle management
- **Welfare & Social Support** - Case management and support tracking
- **Attendance** - Digital check-in with QR codes and reporting
- **Financial Management** - Income, expenses, pledges, and reporting
- **Communication Center** - Bulk SMS/Email and announcements
- **Events & Programs** - Event planning and management
- **Equipment & Assets** - Asset tracking and maintenance
- **Reporting & Analytics** - Custom reports and data visualization
- **Security & Audit** - User authentication and activity logging

### Key Features
- **Role-Based Access Control** - Admin, Storekeeper, Accountant, Sales roles
- **Responsive Design** - Works on desktop, tablet, and mobile devices
- **Modern UI** - Clean interface with gradient green/black/white theme
- **Real-time Notifications** - System alerts and updates
- **Advanced Search** - Global search across all modules
- **Data Export** - PDF, CSV, Excel export capabilities
- **Audit Trail** - Complete activity logging for compliance
- **Secure Authentication** - Password hashing and session management

## 🛠️ Technology Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, JavaScript, Tailwind CSS |
| Backend | PHP 7.4+ |
| Database | MySQL 5.7+ |
| Authentication | Session-based with role management |
| UI Framework | Tailwind CSS |
| Icons | Font Awesome |
| Charts | Chart.js |
| Tables | DataTables |

## 📋 Requirements

- **Web Server**: Apache/Nginx
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Extensions**: PDO, PDO_MySQL, JSON, OpenSSL
- **Browser**: Modern browser with JavaScript enabled

## 🚀 Installation

### Method 1: Web-based Installation (Recommended)

1. **Download and Extract**
   ```bash
   # Extract the files to your web server directory
   # For XAMPP: c:\xampp\htdocs\welfare
   # For WAMP: c:\wamp64\www\welfare
   ```

2. **Set Permissions**
   ```bash
   # Make sure these directories are writable
   chmod 755 uploads/
   chmod 755 logs/
   chmod 755 backups/
   ```

3. **Run Web Installer**
   - Open your browser and navigate to: `http://localhost/welfare/install/install.php`
   - Follow the step-by-step installation wizard:
     - **Step 1**: Configure database connection
     - **Step 2**: Install database schema
     - **Step 3**: Create administrator account
     - **Step 4**: Complete installation

4. **Security**
   - Delete the `install/` directory after installation
   - Change default admin password

### Method 2: Manual Installation

1. **Create Database**
   ```sql
   CREATE DATABASE welfare_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Import Schema**
   ```bash
   mysql -u username -p welfare_system < database/schema.sql
   ```

3. **Configure Database**
   - Edit `config/database.php` with your database credentials

4. **Set Permissions**
   ```bash
   chmod 755 uploads/ logs/ backups/
   ```

## 🔐 Default Login Credentials

After installation, use these credentials to log in:

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | password |

**⚠️ Important**: Change the default password immediately after first login!

## 📁 Project Structure

```
welfare/
├── api/                    # API endpoints
│   ├── dashboard/         # Dashboard APIs
│   └── ...
├── auth/                  # Authentication
│   ├── login.php
│   └── logout.php
├── config/                # Configuration files
│   └── database.php
├── database/              # Database schema
│   └── schema.sql
├── includes/              # Common includes
│   ├── header.php
│   ├── sidebar.php
│   ├── navbar.php
│   └── footer.php
├── install/               # Installation wizard
│   └── install.php
├── uploads/               # File uploads
├── logs/                  # System logs
├── backups/               # Database backups
└── index.php             # Main dashboard
```

## 🎨 Theme Customization

The system uses a gradient green, black, and white color scheme. You can customize the theme by modifying the CSS variables in `includes/header.php`:

```css
.gradient-green-black {
    background: linear-gradient(135deg, #10b981 0%, #059669 50%, #1f2937 100%);
}
```

## 👥 User Roles & Permissions

### Admin
- Full system access
- User management
- System configuration
- All modules access

### Storekeeper
- Members management
- Welfare cases
- Attendance tracking
- Communication

### Accountant
- Financial management
- Reports and analytics
- Budget planning
- Donor statements

### Sales
- Basic dashboard access
- Member viewing
- Event participation

## 🔧 Configuration

### System Settings
Access system settings through: **Settings > System Preferences**

Key configurations:
- Application name and branding
- Currency and date formats
- Email/SMS notifications
- Backup settings
- Security policies

### Email Configuration
Configure SMTP settings for notifications:
1. Go to **Settings > Integration Hub > SMS/Email Providers**
2. Enter your SMTP server details
3. Test the configuration

## 📊 Reporting

The system provides comprehensive reporting capabilities:

- **Financial Reports**: Income/expense analysis, donor statements
- **Member Reports**: Attendance, demographics, status tracking
- **Welfare Reports**: Case statistics, disbursement tracking
- **Custom Reports**: Build your own reports with filters
- **Export Options**: PDF, CSV, Excel formats

## 🔒 Security Features

- **Password Hashing**: Secure bcrypt hashing
- **Session Management**: Secure session handling with timeout
- **Role-Based Access**: Granular permission system
- **Activity Logging**: Complete audit trail
- **Input Validation**: XSS and SQL injection protection
- **CSRF Protection**: Cross-site request forgery prevention

## 🆘 Support & Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Permission Denied**
   - Check file permissions on uploads/, logs/, backups/
   - Ensure web server has write access

3. **Session Issues**
   - Check PHP session configuration
   - Verify session directory is writable

### Getting Help

- Check the system logs in `logs/error.log`
- Review the installation steps
- Ensure all requirements are met

## 🔄 Updates & Maintenance

### Regular Maintenance
- **Backup Database**: Regular automated backups
- **Update Passwords**: Change default passwords
- **Monitor Logs**: Check error logs regularly
- **Update Dependencies**: Keep PHP and MySQL updated

### Backup
The system includes automated backup functionality:
1. Go to **Security & Audit > Data Backup**
2. Configure backup schedule
3. Download manual backups as needed

## 📝 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📞 Contact

For support or questions:
- Email: support@welfare-system.local
- Documentation: Available in the system help section

---

**Built with ❤️ for welfare associations worldwide**
