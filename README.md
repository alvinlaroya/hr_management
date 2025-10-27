# HR Management System

A simple and efficient Human Resources management web application built with PHP, Bootstrap, and MySQL.

## Features

### 🏢 Staff Records Management
- **Employee Information**: Store comprehensive staff personal data including contact details, position, department, and hire date
- **Qualifications Tracking**: Record education, certifications, and training history
- **Attendance Monitoring**: Track daily attendance, hours worked, and attendance status
- **Employee Status**: Manage active/inactive employee status

### 💰 Payroll System
- **Automated Salary Calculation**: Generate payroll with basic salary, overtime, and bonuses
- **Philippine Tax Compliance**: Accurate tax calculations based on Philippine tax brackets
- **Government Contributions**: Automatic computation of SSS, PhilHealth, and Pag-IBIG contributions
- **Payslip Generation**: Professional payslip printing and PDF export
- **Currency Display**: All amounts displayed in Philippine Peso (₱)

### 📅 Leave Management
- **Leave Applications**: Staff can apply for different types of leave
- **Approval Workflow**: HR/Admin can approve or reject leave requests
- **Leave Balance Tracking**: Monitor remaining leave days by type and year
- **Leave Types**: Support for Vacation, Sick, Emergency, Maternity, and Paternity leave

### 🔐 Security & Access Control
- **Role-based Authentication**: Admin, HR, and Employee roles with appropriate permissions
- **Session Management**: Secure login/logout functionality
- **Data Protection**: Password hashing and SQL injection prevention

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5.1.3
- **Icons**: Font Awesome 6.0
- **JavaScript**: Vanilla JS with Bootstrap components

## Installation

### Prerequisites
- XAMPP/LAMPP with PHP 7.4+ and MySQL
- Web server (Apache)
- Modern web browser

### Setup Instructions

1. **Extract Files**
   ```bash
   # Files should be in /opt/lampp/htdocs/hr_management/
   ```

2. **Database Setup**
   - Start XAMPP/LAMPP services
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the `database.sql` file to create the database and tables
   - Or run the SQL commands manually from the file

3. **Configure Database Connection**
   - Edit `includes/config.php` if needed
   - Default settings:
     - Host: localhost
     - Database: hr_management
     - Username: root
     - Password: (empty)

4. **Access the Application**
   - Open web browser
   - Navigate to: `http://localhost/hr_management/`
   - Use demo credentials to login

## Demo Login Credentials

### Administrator Account
- **Username**: admin
- **Password**: password
- **Permissions**: Full access to all modules

### HR Account  
- **Username**: hr
- **Password**: password
- **Permissions**: Staff and payroll management, leave approvals

## Application Structure

```
hr_management/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom styling
│   └── js/
│       └── main.js            # JavaScript functions
├── includes/
│   ├── config.php             # Database configuration
│   ├── auth.php               # Authentication functions
│   ├── header.php             # Common header
│   └── footer.php             # Common footer
├── modules/                   # Future module extensions
├── database.sql               # Database schema
├── index.php                  # Main entry point
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── dashboard.php              # Main dashboard
├── staff.php                  # Staff management
├── payroll.php               # Payroll system
├── leave.php                 # Leave management
└── profile.php               # User profile
```

## Key Features Explained

### Philippine Payroll Compliance
The system implements Philippine tax and contribution calculations:
- **Income Tax**: Based on TRAIN law tax brackets
- **SSS Contributions**: Employee share calculations
- **PhilHealth**: 2.75% premium with min/max limits
- **Pag-IBIG**: 1-2% contribution based on salary

### Leave Balance System
- Automatic allocation of annual leave allowances
- Real-time balance updates when leaves are approved
- Yearly reset and carryover management
- Multiple leave types with different allocations

### Role-Based Access
- **Admin**: Complete system access
- **HR**: Staff and payroll management, leave approvals
- **Employee**: View own information, apply for leaves

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- Session-based authentication
- CSRF protection on forms
- Input sanitization and validation

## Browser Compatibility

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## Mobile Responsiveness

The application is fully responsive and works well on:
- Desktop computers
- Tablets
- Mobile phones

## Future Enhancements

Potential features for future versions:
- Employee self-service portal
- Performance evaluation module
- Training management system
- Document management
- Email notifications
- Advanced reporting and analytics
- Mobile app integration
- Biometric attendance integration

## Support

For technical issues or questions:
1. Check the database connection settings
2. Ensure all PHP extensions are enabled
3. Verify file permissions
4. Check PHP error logs

## License

This project is created for educational and demonstration purposes. Feel free to modify and use as needed.

## Development Notes

- Built with security best practices
- Follows PHP coding standards
- Responsive design principles
- Clean and maintainable code structure
- Comprehensive commenting for easy understanding

---

**HR Management System v1.0** - A complete solution for small to medium business HR needs.