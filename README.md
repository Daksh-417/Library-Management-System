# Library Management System

A comprehensive web-based Library Management System built with PHP, MySQL, and Bootstrap that helps manage library operations efficiently.

## 🌟 Features

### For Librarians/Admins
- 📊 Dashboard with library statistics
- 📚 Complete book management (add, edit, delete)
- 👥 Member management system
- 🔄 Book borrowing and return management
- 📈 Reports and analytics
- ⚙️ User role management

### For Students/Members
- 🏠 Public homepage with book browsing
- 🔍 Search and browse available books
- 📖 View borrowing history
- 👤 Profile management
- 📋 Book borrow requests
- 📱 Responsive design for all devices

## 🛠 Technology Stack

- **Backend:** PHP 7.4+
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5
- **Database:** MySQL
- **Server:** Apache
- **Icons:** Font Awesome
- **Authentication:** Session-based

## 📋 Prerequisites

Before installing, make sure you have:
- Web server (Apache, Nginx, or XAMPP/WAMP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser with JavaScript enabled

## 🚀 Installation Guide

### Step 1: Download and Setup
1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/library-management-system.git
   cd library-management-system
   ```

2. **Set up the database**
   - Create a MySQL database named `library_management`
   - Import the SQL file from the `database/` folder:
   ```bash
   mysql -u yourusername -p library_management < database/library_system.sql
   ```

3. **Configure database connection**
   - Edit `config/database.php` with your database credentials:
   ```php
   private $host = "localhost";
   private $db_name = "library_management";
   private $username = "your_username";
   private $password = "your_password";
   ```

### Step 2: Web Server Configuration

#### For XAMPP/WAMP:
1. Copy the project folder to your web server directory:
   - **XAMPP:** `C:\xampp\htdocs\`
   - **WAMP:** `C:\wamp64\www\`

2. Start Apache and MySQL services

3. Access the application:
   ```
   http://localhost/library-management-system
   ```

#### For Live Server:
1. Upload all files to your web hosting via FTP/cPanel
2. Create MySQL database through your hosting control panel
3. Import the SQL file to your database
4. Update database configuration in `config/database.php`

### Step 3: Verify Installation
1. Open your web browser and navigate to your project URL
2. You should see the library homepage
3. Test login with default credentials:
   - **Admin:** `admin` / `password`
   - **Student:** `student` / `password`

## 📁 Project Structure

```
library-management-system/
├── index.php                 # Public homepage
├── login.php                 # Login page
├── register.php              # User registration
├── dashboard.php             # Admin dashboard
├── student_dashboard.php     # Student dashboard
├── books.php                 # Book management
├── members.php               # Member management
├── borrow.php                # Book borrowing
├── return.php                # Book returns
├── reports.php               # Reports and analytics
├── request_book.php          # Book borrow requests
├── my_borrowings.php         # Student borrow history
├── my_profile.php            # Student profile
├── logout.php                # Logout script
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── header.php            # Common header
│   ├── footer.php            # Common footer
│   └── auth.php              # Authentication functions
├── css/
│   └── style.css             # Custom styles
├── js/
│   └── script.js             # JavaScript functions
└── database/
    └── library_system.sql    # Database schema and sample data
```

## 🔧 Configuration

### Database Setup
1. Create a new MySQL database
2. Import the SQL file from `database/library_system.sql`
3. Update database credentials in `config/database.php`

### File Permissions
Ensure these directories have write permissions:
- Project root directory
- `config/` directory

### Security Notes
- Change default passwords after first login
- Keep `config/database.php` secure
- Regularly update the system

## 👥 Default Users

After installation, you can login with:

### Administrator
- **Username:** `admin`
- **Password:** `password`
- **Access:** Full system access

### Student
- **Username:** `student`
- **Password:** `password`
- **Access:** Student features only

## 🎯 Usage Guide

### For Librarians:
1. Login with admin credentials
2. Manage books from the Books section
3. Add and manage members
4. Process book borrow and return requests
5. Generate reports from the Reports section

### For Students:
1. Browse books on the homepage
2. Register for a new account
3. Login to access student features
4. Request to borrow books
5. View borrowing history and profile

## 🔒 Security Features

- Password hashing
- Session-based authentication
- SQL injection prevention
- XSS protection
- Role-based access control
- Input validation

## 🐛 Troubleshooting

### Common Issues:

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Verify MySQL service is running
   - Ensure database exists

2. **Page Not Found (404)**
   - Check if mod_rewrite is enabled
   - Verify .htaccess file is present
   - Check file permissions

3. **Login Issues**
   - Clear browser cache and cookies
   - Check session configuration
   - Verify user exists in database

4. **PHP Errors**
   - Check PHP version (requires 7.4+)
   - Enable error reporting for debugging
   - Check file permissions

### Debug Mode:
To enable debugging, add this to `config/database.php`:
```php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
```

## 📞 Support

If you encounter any issues:
1. Check the troubleshooting section above
2. Verify all installation steps were followed
3. Check server error logs
4. Create an issue on GitHub with:
   - Error message
   - PHP version
   - MySQL version
   - Steps to reproduce

## 🤝 Contributing

We welcome contributions! Please:
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🙏 Acknowledgments

- Bootstrap for the responsive design
- Font Awesome for icons
- PHP and MySQL communities

---

**Note:** This is a educational project. For production use, consider additional security measures and testing.

**Happy Reading! 📚**
