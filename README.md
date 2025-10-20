# E-Barangay System

A comprehensive web-based barangay management system built with PHP, MySQL, and Bootstrap.

## Features

- **User Authentication**: Secure login and registration system
- **Role-based Access**: Admin, Staff, and Resident roles
- **Document Requests**: Online document request system
- **Announcements**: Community announcements management
- **User Management**: Admin panel for managing users
- **Responsive Design**: Mobile-friendly Bootstrap interface

## Requirements

- XAMPP (Apache, MySQL, PHP 7.4+)
- Web browser (Chrome, Firefox, Safari, Edge)

## Installation Steps

### 1. Setup XAMPP
1. Make sure XAMPP is installed and running
2. Start Apache and MySQL services from XAMPP Control Panel

### 2. Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Import the database:
   - Click "Import" tab
   - Choose file: `database/ebarangay.sql`
   - Click "Go" to import

### 3. File Setup
1. Copy all project files to `c:\xampp\htdocs\e-barangay\`
2. Ensure proper folder structure:
   ```
   e-barangay/
   ├── assets/
   │   ├── css/
   │   └── js/
   ├── auth/
   ├── config/
   ├── database/
   ├── includes/
   ├── login.php
   ├── register.php
   ├── dashboard.php
   └── README.md
   ```

### 4. Access the System
1. Open web browser
2. Navigate to: `http://localhost/e-barangay`
3. You will be redirected to the login page

## Default Login Credentials

**Admin Account:**
- Username: `admin`
- Password: `admin123`

## Creating Additional Admin Accounts

Once logged in as an admin, you can create additional admin or staff accounts:

1. **Via Navigation Menu:**
   - Go to Admin → Create Admin Account

2. **Via Dashboard:**
   - Click "Create Admin" in the Quick Actions section

3. **Direct URL:**
   - Navigate to: `http://localhost/e-barangay/admin_register.php`

**Note:** Only existing administrators can create new admin accounts. This ensures proper security and authorization.

## File Structure

```
e-barangay/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom CSS styles
│   └── js/
│       └── main.js            # Custom JavaScript
├── auth/
│   ├── login_process.php      # Login handler
│   ├── register_process.php   # Registration handler
│   └── logout.php             # Logout handler
├── config/
│   └── database.php           # Database connection
├── database/
│   └── ebarangay.sql          # Database structure
├── includes/
│   ├── header.php             # Common header
│   ├── footer.php             # Common footer
│   └── session.php            # Session management
├── login.php                  # Login page
├── register.php               # Registration page
├── dashboard.php              # Main dashboard
└── README.md                  # This file
```

## Database Tables

1. **users** - User accounts and profiles
2. **barangay_officials** - Barangay officials information
3. **document_requests** - Document request records
4. **announcements** - Community announcements

## User Roles

1. **Admin** - Full system access
2. **Staff** - Limited administrative access
3. **Resident** - Basic user access

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using prepared statements
- Session management
- Input validation and sanitization
- CSRF protection ready

## Next Steps

After basic setup, you can extend the system with:

1. **Document Management Pages**
2. **Announcement Management**
3. **User Profile Management**
4. **Admin Panel**
5. **Reports and Analytics**

## Troubleshooting

### Common Issues:

1. **Database Connection Error**
   - Check if MySQL is running in XAMPP
   - Verify database credentials in `config/database.php`

2. **Page Not Found**
   - Ensure files are in correct XAMPP htdocs directory
   - Check file permissions

3. **Login Issues**
   - Verify database was imported correctly
   - Check if default admin user exists

## Support

For issues or questions, check the code comments or review the database structure in `database/ebarangay.sql`.

## License

This project is open source and available under the MIT License.
