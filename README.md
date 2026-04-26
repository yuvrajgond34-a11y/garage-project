# Garage Service Center Management System

A comprehensive PHP-based garage service center management system for mid-scale operations.
<img width="1920" height="1020" alt="image" src="https://github.com/user-attachments/assets/9d104f97-eecc-4b43-a36b-fcf68197e2dd" />
<img width="1920" height="1020" alt="image" src="https://github.com/user-attachments/assets/2a062bc7-f7ee-43d0-9363-2c7b9eb824b2" />
<img width="1920" height="1020" alt="image" src="https://github.com/user-attachments/assets/af34375d-5716-43b7-a1f7-a6f7dec44478" />
<img width="1920" height="1020" alt="image" src="https://github.com/user-attachments/assets/d3622f53-ed9b-4d01-885d-0cb56f73c09b" />
<img width="1920" height="1020" alt="image" src="https://github.com/user-attachments/assets/96a9b4e7-ffe5-45c8-a5df-3a147931ff92" />

## Features

- **User Management**: Role-based access control (Admin, Manager, Mechanic, Receptionist)
- **Customer Management**: Add, edit, delete and search customers
- **Vehicle Management**: Track customer vehicles with detailed information
- **Job Cards**: Create and manage service job cards with status tracking
- **Services**: Manage service offerings with pricing and estimated time
- **Parts/Inventory**: Track spare parts with stock levels and alerts
- **Invoices**: Generate invoices with GST support and payment tracking
- **Reports**: Sales reports, revenue statistics, and low stock alerts

## Technology Stack

- **Backend**: PHP 7.4+ with PDO
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **Icons**: Font Awesome 6.0

## Prerequisites

- Web server (Apache/Nginx/XAMPP/WAMP)
- PHP 7.4 or higher
- MySQL 5.7 or higher

## Installation

### 1. Database Setup

1. Open phpMyAdmin or MySQL command line
2. Create a new database named `garage_db`
3. Import the schema file:
   ```
   database/schema.sql
   ```

### 2. Configure Database

Edit `config/database.php` and update the following:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'garage_db');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');          // Your MySQL password
```

### 3. Web Server Configuration

**For XAMPP:**
- Place the project folder in `htdocs/`
- Access via: `http://localhost/projectphp/`

**For WAMP:**
- Place the project folder in `www/`
- Access via: `http://localhost/projectphp/`

### 4. Default Login

```
Username: admin
Password: admin123
```

## Project Structure

```
projectphp/
├── assets/
│   └── css/
│       └── style.css
├── classes/
│   ├── Customer.php
│   ├── Database.php
│   ├── Invoice.php
│   ├── JobCard.php
│   ├── Parts.php
│   ├── Service.php
│   ├── User.php
│   └── Vehicle.php
├── config/
│   └── database.php
├── database/
│   └── schema.sql
├── index.php
├── login.php
├── logout.php
├── customers.php
├── vehicles.php
├── jobcards.php
├── services.php
├── parts.php
├── invoices.php
├── reports.php
└── users.php
```

## User Roles & Permissions

| Role | Permissions |
|------|-------------|
| Admin | Full access to all features |
| Manager | Dashboard, Job Cards, Reports, Inventory |
| Mechanic | View Jobs, Update Status, View Parts |
| Receptionist | Create Jobs, Customers, Invoices |

## Screenshots

The system includes:
- Dashboard with statistics
- Customer/Vehicle management
- Job card creation and tracking
- Service and parts management
- Invoice generation
- Financial reports

## Troubleshooting

### Database Connection Error
- Check MySQL service is running
- Verify database credentials in `config/database.php`

### Session Issues
- Ensure PHP session is enabled
- Check session directory permissions

### Permission Issues
- Ensure web server has read/write permissions to the project folder

## License

This project is for educational and demonstration purposes.

## Support

For issues or questions, please refer to the documentation or contact the development team.
