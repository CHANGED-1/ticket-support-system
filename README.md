# IT Support Ticket System

A comprehensive internal IT support ticket management system built with PHP, MySQL, HTML, CSS (Bootstrap 5), and JavaScript. This system streamlines IT support operations by providing an organized platform for employees to submit support requests and IT staff to manage and resolve them efficiently.

![IT Support System](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1.svg)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

## 📋 Table of Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [System Requirements](#system-requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage Guide](#usage-guide)
- [User Roles](#user-roles)
- [Database Schema](#database-schema)
- [Security Features](#security-features)
- [Directory Structure](#directory-structure)
- [API Documentation](#api-documentation)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)
- [License](#license)
- [Support](#support)

## ✨ Features

### Core Features
- **User Authentication & Authorization**
  - Secure login system with password hashing
  - Role-based access control (Employee, IT Staff, Admin)
  - Session management
  - Password change functionality

- **Ticket Management**
  - Create, view, update, and track support tickets
  - Rich ticket details with subject and description
  - File attachments support (up to 5MB)
  - Priority levels: Low, Medium, High, Urgent
  - Status tracking: Open, In Progress, Resolved, Closed
  - Unique ticket number generation (IT-YYYY-####)

- **Comments & Communication**
  - Add comments to tickets
  - Internal notes (visible only to IT staff)
  - Public comments (visible to ticket creator and IT staff)
  - Comment history with timestamps

- **Category System**
  - Predefined categories: Hardware, Software, Network, Access, Email, Other
  - Admin can add/edit categories
  - Category-based filtering

- **Assignment System**
  - Assign tickets to specific IT staff members
  - View assigned tickets
  - Track workload distribution

- **Search & Filtering**
  - Search by ticket number, subject, or description
  - Filter by status, priority, category
  - Filter by assignment
  - Date range filtering

- **Dashboard & Analytics**
  - Real-time statistics
  - Ticket count by status
  - Priority distribution
  - Recent tickets overview
  - IT staff performance metrics

### Admin Features
- **User Management**
  - Create new users
  - Edit user roles (Employee, IT Staff, Admin)
  - Activate/deactivate users
  - Reset user passwords
  - View user statistics

- **Category Management**
  - Add new categories
  - Edit existing categories
  - Enable/disable categories
  - View ticket count per category

- **Reports & Analytics**
  - Overall system statistics
  - Tickets by category distribution
  - Tickets by status breakdown
  - Tickets by priority analysis
  - Top users by ticket count
  - IT staff performance reports
  - Average resolution time
  - 30-day ticket trend
  - Exportable reports (print-friendly)

### Additional Features
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
- **Auto-save Drafts**: Automatically saves ticket drafts while composing
- **Flash Messages**: User-friendly notifications for actions
- **Pagination**: Efficient handling of large ticket lists
- **Time Tracking**: Shows "time ago" for easy reference
- **Print Support**: Print-friendly report pages
- **Clean URLs**: SEO-friendly URL structure
- **Error Handling**: Custom 404 and 403 error pages

## 📸 Screenshots

### Dashboard
The main dashboard provides an overview of ticket statistics and recent activity.

### Ticket Creation
Easy-to-use form for submitting new support requests with category selection, priority setting, and file attachments.

### Ticket Detail View
Comprehensive ticket view with full details, comment thread, and management actions for IT staff.

### Admin Reports
Detailed analytics and reports showing system performance and IT staff metrics.

## 💻 System Requirements

### Minimum Requirements
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: 7.4 or higher (8.0+ recommended)
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **Storage**: 100MB minimum (more for file attachments)
- **Memory**: 128MB PHP memory limit (256MB recommended)

### PHP Extensions Required
- PDO
- PDO_MySQL
- mbstring
- fileinfo
- session
- json

### Apache Modules Required
- mod_rewrite (for clean URLs)
- mod_headers (for security headers)

### Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## 🚀 Installation

### Step 1: Download/Clone Project
```bash
# Clone the repository
git clone https://github.com/CHANGED-1/ticket-support-system.git

# Navigate to project directory
cd it-support-system
```

Or download the ZIP file and extract it to your web server directory.

### Step 2: Create Database
```bash
# Login to MySQL
mysql -u root -p

# Create database and import schema
mysql -u root -p < sql/schema.sql
```

Or use phpMyAdmin:
1. Create a new database named `it_support_db`
2. Import the `sql/schema.sql` file

### Step 3: Configure Database Connection

Edit `config/database.php`:
```php
<?php
define('DB_HOST', 'localhost');        // Your MySQL host
define('DB_USER', 'your_username');    // Your MySQL username
define('DB_PASS', 'your_password');    // Your MySQL password
define('DB_NAME', 'it_support_db');    // Database name
```

### Step 4: Configure Site Settings

Edit `config/config.php`:
```php
<?php
// Update to match your installation path
define('SITE_URL', 'http://localhost/it-support-system/public');

// Update admin email
define('ADMIN_EMAIL', 'admin@yourcompany.com');

// Adjust timezone if needed
date_default_timezone_set('Africa/Kampala');
```

### Step 5: Set Directory Permissions
```bash
# Make uploads directory writable
chmod 755 assets/uploads

# Secure config files
chmod 644 config/*.php

# On Linux/Mac, you might need to set ownership
chown -R www-data:www-data assets/uploads
```

### Step 6: Configure Apache (if using Apache)

Ensure `.htaccess` is enabled and `mod_rewrite` is active:
```bash
# Enable mod_rewrite
sudo a2enmod rewrite

# Restart Apache
sudo systemctl restart apache2
```

Update your Apache virtual host to allow `.htaccess`:
```apache
<Directory "/path/to/it-support-system">
    AllowOverride All
    Require all granted
</Directory>
```

### Step 7: Access the System

Open your browser and navigate to:
```
http://localhost/it-support-system/public/
```

Or if using a virtual host:
```
http://support.yourcompany.local/
```

## ⚙️ Configuration

### Default Login Credentials

The system comes with three default accounts:

| Role | Email | Password | Description |
|------|-------|----------|-------------|
| Admin | admin@company.com | password | Full system access |
| IT Staff | support@company.com | password | Ticket management access |
| Employee | employee@company.com | password | Basic user access |

**⚠️ CRITICAL SECURITY NOTICE:**
Change all default passwords immediately after installation!

### File Upload Settings

Edit `config/config.php` to adjust file upload settings:
```php
// Maximum file size (in bytes) - default 5MB
define('MAX_FILE_SIZE', 5242880);

// Allowed file types
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'txt']);

// Upload directory path
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
```

### Pagination Settings
```php
// Number of items per page
define('ITEMS_PER_PAGE', 20);
```

### Session Security

For production environments, enable secure cookies in `config/config.php`:
```php
// Set to 1 if using HTTPS
ini_set('session.cookie_secure', 1);
```

## 📖 Usage Guide

### For Employees

#### Creating a Ticket
1. Login to the system
2. Click "Create New Ticket" or navigate to Tickets → New Ticket
3. Fill in the ticket details:
   - **Subject**: Brief summary of your issue
   - **Category**: Select the appropriate category
   - **Priority**: Choose based on urgency
   - **Description**: Detailed explanation of the issue
   - **Attachment** (optional): Upload supporting files
4. Click "Submit Ticket"
5. Note your ticket number for reference

#### Tracking Your Tickets
1. Go to "My Tickets" from the navigation
2. View all your submitted tickets
3. Click on any ticket to see details and updates
4. Add comments for additional information
5. Check status updates from IT staff

#### Adding Comments
1. Open the ticket
2. Scroll to the comments section
3. Type your message
4. Click "Post Comment"

### For IT Staff

#### Viewing Tickets
- **All Tickets**: View all system tickets
- **My Assigned**: View tickets assigned to you
- **Unassigned**: View tickets needing assignment
- **By Status**: Filter by open, in progress, resolved, or closed
- **By Priority**: Filter by urgency level

#### Managing Tickets
1. Open any ticket
2. Use the sidebar actions:
   - **Update Status**: Change ticket status
   - **Assign To**: Assign to yourself or team member
   - **Update Priority**: Adjust urgency if needed
3. Add comments (public or internal)
4. Track resolution time

#### Adding Internal Notes
1. Open the ticket
2. Write your comment
3. Check "Internal note" checkbox
4. Click "Post Comment"
5. Internal notes are only visible to IT staff

#### Resolving Tickets
1. Complete the necessary work
2. Add a final comment explaining the resolution
3. Update status to "Resolved"
4. System automatically records resolution time

### For Administrators

#### Managing Users
1. Navigate to IT Admin → Manage Users
2. **Create User**: Click "Add New User"
   - Enter employee ID, email, name
   - Set department and role
   - Set initial password
3. **Edit User**: Use dropdown to change role
4. **Deactivate User**: Click X button
5. **Reset Password**: Click key icon

#### Managing Categories
1. Navigate to IT Admin → Manage Categories
2. **Add Category**: Click "Add New Category"
3. **Edit Category**: Click pencil icon
4. **Disable Category**: Click toggle button

#### Viewing Reports
1. Navigate to IT Admin → Reports
2. Set date range filter
3. View statistics:
   - Overall ticket metrics
   - Category distribution
   - Status breakdown
   - Priority analysis
   - Top users
   - IT staff performance
   - 30-day trend
4. Click "Print Report" to export

## 👥 User Roles

### Employee
**Access Level**: Basic

**Permissions**:
- Create support tickets
- View own tickets only
- Add comments to own tickets
- Update own profile
- View dashboard (personal stats)

**Restrictions**:
- Cannot view other users' tickets
- Cannot access admin features
- Cannot assign or update tickets

### IT Staff
**Access Level**: Elevated

**Permissions**:
- All Employee permissions
- View all tickets in the system
- Assign tickets to self or team
- Update ticket status and priority
- Add internal notes
- View unassigned tickets
- Access IT staff dashboard

**Restrictions**:
- Cannot manage users
- Cannot manage categories
- Limited access to reports

### Administrator
**Access Level**: Full

**Permissions**:
- All IT Staff permissions
- Create, edit, delete users
- Manage user roles
- Reset user passwords
- Create and manage categories
- View comprehensive reports
- Access all system features
- System configuration

## 🗄️ Database Schema

### Tables Overview

#### `users`
Stores user account information.

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| employee_id | VARCHAR(50) | Unique employee identifier |
| email | VARCHAR(255) | User email (login) |
| password | VARCHAR(255) | Hashed password |
| full_name | VARCHAR(255) | User's full name |
| department | VARCHAR(100) | User's department |
| role | ENUM | employee, it_staff, admin |
| created_at | TIMESTAMP | Account creation date |
| last_login | TIMESTAMP | Last login time |
| is_active | BOOLEAN | Account status |

#### `tickets`
Stores support ticket information.

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| ticket_number | VARCHAR(20) | Unique ticket ID |
| user_id | INT | Creator (FK to users) |
| category_id | INT | Category (FK to categories) |
| assigned_to | INT | Assigned staff (FK to users) |
| subject | VARCHAR(255) | Ticket subject |
| description | TEXT | Detailed description |
| priority | ENUM | low, medium, high, urgent |
| status | ENUM | open, in_progress, resolved, closed |
| created_at | TIMESTAMP | Creation time |
| updated_at | TIMESTAMP | Last update time |
| resolved_at | TIMESTAMP | Resolution time |

#### `categories`
Stores ticket categories.

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| name | VARCHAR(100) | Category name |
| description | TEXT | Category description |
| is_active | BOOLEAN | Status |

#### `ticket_comments`
Stores ticket comments and updates.

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| ticket_id | INT | Ticket (FK to tickets) |
| user_id | INT | Commenter (FK to users) |
| comment | TEXT | Comment text |
| is_internal | BOOLEAN | Internal note flag |
| created_at | TIMESTAMP | Comment time |

#### `attachments`
Stores ticket file attachments.

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| ticket_id | INT | Ticket (FK to tickets) |
| filename | VARCHAR(255) | Original filename |
| filepath | VARCHAR(500) | Stored filename |
| filesize | INT | File size in bytes |
| uploaded_by | INT | Uploader (FK to users) |
| uploaded_at | TIMESTAMP | Upload time |

### Entity Relationship Diagram
```
users (1) ←→ (N) tickets
users (1) ←→ (N) ticket_comments
users (1) ←→ (N) attachments
tickets (1) ←→ (N) ticket_comments
tickets (1) ←→ (N) attachments
categories (1) ←→ (N) tickets
users (assigned_to) (1) ←→ (N) tickets
```

## 🔒 Security Features

### Authentication & Authorization
- **Password Hashing**: Passwords stored using PHP's `password_hash()` with bcrypt
- **Session Management**: Secure session handling with HttpOnly cookies
- **Role-Based Access Control**: Enforced at every page level
- **Login Attempt Tracking**: Last login timestamp recorded

### Input Security
- **SQL Injection Prevention**: All queries use prepared statements with PDO
- **XSS Protection**: All output sanitized with `htmlspecialchars()`
- **CSRF Protection**: Token validation on all form submissions
- **File Upload Validation**: Type, size, and extension checks

### Data Protection
- **Parameterized Queries**: Zero raw SQL with user input
- **Input Sanitization**: All input cleaned before processing
- **Output Encoding**: HTML entities encoded
- **Error Handling**: Generic error messages to users, detailed logs for admins

### Server Security
- **HTTP Headers**: X-Content-Type-Options, X-Frame-Options, X-XSS-Protection
- **Directory Protection**: `.htaccess` prevents direct access to sensitive files
- **File Permissions**: Restricted access to config files
- **Upload Directory**: No script execution in uploads folder

### Security Best Practices Implemented
1. ✅ Never store plain text passwords
2. ✅ Use prepared statements for all database queries
3. ✅ Validate and sanitize all user input
4. ✅ Implement CSRF token protection
5. ✅ Escape all output
6. ✅ Use HTTPS in production (recommended)
7. ✅ Regular security audits recommended
8. ✅ Keep dependencies updated

## 📁 Directory Structure
```
it-support-system/
│
├── config/                          # Configuration files
│   ├── database.php                 # Database connection settings
│   ├── config.php                   # General application settings
│   └── constants.php                # System constants
│
├── includes/                        # Common includes
│   ├── header.php                   # Page header with navigation
│   ├── footer.php                   # Page footer
│   ├── auth.php                     # Authentication middleware
│   └── functions.php                # Utility functions
│
├── classes/                         # PHP classes
│   ├── Database.php                 # Database wrapper class
│   ├── User.php                     # User management class
│   ├── Ticket.php                   # Ticket operations class
│   └── Category.php                 # Category management class
│
├── public/                          # Publicly accessible files
│   │
│   ├── index.php                    # Dashboard/home page
│   ├── login.php                    # Login page
│   ├── logout.php                   # Logout handler
│   ├── profile.php                  # User profile page
│   ├── 404.php                      # Not found error page
│   ├── 403.php                      # Access denied error page
│   ├── .htaccess                    # Apache configuration
│   │
│   ├── tickets/                     # Ticket management
│   │   ├── create.php               # Create new ticket
│   │   ├── list.php                 # List all tickets
│   │   ├── view.php                 # View ticket details
│   │   └── update.php               # Update ticket (future)
│   │
│   └── admin/                       # Admin pages
│       ├── users.php                # User management
│       ├── categories.php           # Category management
│       └── reports.php              # Reports and analytics
│
├── assets/                          # Static assets
│   ├── css/                         # Stylesheets
│   │   ├── style.css                # Main stylesheet
│   │   └── admin.css                # Admin-specific styles
│   │
│   ├── js/                          # JavaScript files
│   │   ├── main.js                  # Main JavaScript
│   │   └── tickets.js               # Ticket-specific JavaScript
│   │
│   └── uploads/                     # User-uploaded files
│       └── .htaccess                # Prevent script execution
│
├── sql/                             # Database files
│   └── schema.sql                   # Database schema and seed data
│
├── .htaccess                        # Root Apache configuration
├── README.md                        # This file
└── LICENSE                          # License file
```

## 📡 API Documentation

While this system doesn't have a REST API yet, it's structured to easily add one. Here's the planned structure:

### Planned Endpoints
```
GET    /api/tickets                  # List all tickets
POST   /api/tickets                  # Create new ticket
GET    /api/tickets/:id              # Get ticket details
PUT    /api/tickets/:id              # Update ticket
DELETE /api/tickets/:id              # Delete ticket

GET    /api/tickets/:id/comments     # Get ticket comments
POST   /api/tickets/:id/comments     # Add comment

GET    /api/users                    # List users
POST   /api/users                    # Create user
GET    /api/users/:id                # Get user details
PUT    /api/users/:id                # Update user

GET    /api/categories               # List categories
POST   /api/categories               # Create category
```

## 🐛 Troubleshooting

### Common Issues and Solutions

#### 1. Database Connection Error

**Problem**: "Connection failed" error on login page

**Solutions**:
```bash
# Check database credentials in config/database.php
# Verify MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u your_username -p
```

#### 2. File Upload Not Working

**Problem**: Files not uploading or "Permission denied" error

**Solutions**:
```bash
# Check directory permissions
ls -la assets/uploads

# Fix permissions
chmod 755 assets/uploads
chown www-data:www-data assets/uploads

# Check PHP upload settings in php.ini
upload_max_filesize = 5M
post_max_size = 6M
```

#### 3. Login Issues

**Problem**: Cannot login even with correct credentials

**Solutions**:
- Clear browser cache and cookies
- Check if sessions are enabled in PHP
- Verify user is active: `SELECT is_active FROM users WHERE email='your@email.com'`
- Check password hash is correct

#### 4. Blank Page After Login

**Problem**: White/blank screen after successful login

**Solutions**:
```bash
# Enable PHP error reporting
# Add to config/config.php temporarily:
error_reporting(E_ALL);
ini_set('display_errors', 1);

# Check PHP error log
tail -f /var/log/apache2/error.log
```

#### 5. 404 Error on All Pages

**Problem**: All pages show 404 except index.php

**Solutions**:
```bash
# Enable mod_rewrite
sudo a2enmod rewrite

# Check .htaccess is present
ls -la public/.htaccess

# Verify AllowOverride in Apache config
AllowOverride All
```

#### 6. CSS Not Loading

**Problem**: Page displays without styling

**Solutions**:
- Check SITE_URL in `config/config.php` matches your installation
- Verify assets directory is accessible
- Check browser console for 404 errors
- Clear browser cache

#### 7. Session Timeout Too Short

**Problem**: Logged out too frequently

**Solutions**:
```php
// Add to config/config.php
ini_set('session.gc_maxlifetime', 7200); // 2 hours
session_set_cookie_params(7200);
```

#### 8. Email Not Sending (Future Feature)

**Problem**: System notifications not being sent

**Solutions**:
- Configure SMTP settings in config/config.php
- Test mail function: `php -r "mail('test@example.com','test','test');"`
- Check mail logs: `tail -f /var/log/mail.log`

### Debug Mode

To enable debug mode for development:
```php
// In config/config.php
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
```

### Getting More Help

If you encounter issues not covered here:

1. Check PHP error logs
2. Check Apache/Nginx error logs  
3. Enable debug mode to see detailed errors
4. Search for the specific error message online
5. Contact your system administrator

## 🤝 Contributing

We welcome contributions! Here's how you can help:

### Reporting Bugs

1. Check if the bug has already been reported
2. Include detailed steps to reproduce
3. Specify your environment (PHP version, OS, browser)
4. Include error messages and screenshots

### Suggesting Enhancements

1. Describe the feature clearly
2. Explain why it would be useful
3. Provide examples of how it would work

### Pull Requests

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Coding Standards

- Follow PSR-12 coding standards for PHP
- Use meaningful variable and function names
- Comment complex logic
- Test your changes thoroughly
- Update documentation

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.
```
MIT License

Copyright (c) 2026 IT Support System

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

## 📞 Support

### Getting Help

- **Documentation**: Read this README thoroughly
- **FAQ**: Check the Troubleshooting section
- **Issues**: Report bugs on GitHub Issues
- **Email**: consult@guloba.com

### System Requirements Help

Need help with installation? Contact your IT department or system administrator.

### Feature Requests

Have an idea for a new feature? Open an issue with the "enhancement" label.

## 🎯 Roadmap

### Version 1.1 (Planned)
- [ ] Email notifications for ticket updates
- [ ] Email templates customization
- [ ] Ticket export to PDF
- [ ] Advanced search with multiple criteria
- [ ] Ticket templates for common issues

### Version 1.2 (Future)
- [ ] Knowledge base integration
- [ ] FAQ system
- [ ] SLA (Service Level Agreement) management
- [ ] Automated ticket routing based on keywords
- [ ] Custom fields for tickets

### Version 2.0 (Long-term)
- [ ] REST API
- [ ] Mobile app (iOS/Android)
- [ ] Multi-language support
- [ ] Advanced reporting with charts
- [ ] Integration with external tools (Slack, Teams)
- [ ] Asset management
- [ ] Time tracking per ticket

## 🙏 Acknowledgments

- Bootstrap team for the excellent CSS framework
- Bootstrap Icons for the icon set
- PHP community for best practices and security guidelines
- All contributors who help improve this system

## 📊 Project Statistics

- **Lines of Code**: ~5,000+
- **Number of Files**: 30+
- **Database Tables**: 5
- **Features**: 40+
- **Security Features**: 10+

## 📝 Changelog

### Version 1.0.0 (2024-01-06)
- Initial release
- User authentication and authorization
- Ticket creation and management
- Comment system
- File attachments
- Category management
- User management
- Reports and analytics
- Responsive design

---

**Made with ❤️ for IT Support Teams**

<!-- For more information, visit our [documentation](https://docs.yourcompany.com) or contact consult@guloba.com -->