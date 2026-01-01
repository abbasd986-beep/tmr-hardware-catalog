# TMR - Product Management System

A PHP-based product and brand management system with admin panel.

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB)
- Web server (Apache/Nginx) or PHP built-in server

## Setup Instructions

### 1. Database Configuration

1. Create a MySQL database:
   ```sql
   CREATE DATABASE tmr_db;
   ```

2. Update database credentials in `includes/config.php`:
   ```php
   $db_host = 'localhost';
   $db_name = 'tmr_db';
   $db_username = 'your_username';
   $db_password = 'your_password';
   ```

### 2. Database Schema

Run the following SQL to create the required tables:

```sql
-- Create admins table
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create brands table
CREATE TABLE IF NOT EXISTS `brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create products table
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `brand_id` int(11) NOT NULL,
  `category` varchar(255) DEFAULT NULL,
  `short_description` text,
  `image` varchar(255) DEFAULT NULL,
  `featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `brand_id` (`brand_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create a default admin user (password: admin123)
-- Change the password after first login!
INSERT INTO `admins` (`email`, `password`) VALUES 
('admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
```

**Note:** The default admin password is `admin123`. Change it immediately after first login!

### 3. File Permissions

Ensure the uploads directories are writable:
```bash
chmod 755 uploads/brands
chmod 755 uploads/products
```

On Windows, make sure the directories exist and have proper permissions.

### 4. Running the Application

#### Option 1: PHP Built-in Server (Development)

From the project root directory, run:
```bash
php -S localhost:8000
```

Then access:
- Public site: http://localhost:8000/public/products.php
- Admin panel: http://localhost:8000/admin/login.php

#### Option 2: Apache/Nginx (Production)

1. Point your web server document root to the project directory
2. Configure URL rewriting if needed
3. Access via your configured domain/IP

### 5. First Login

- URL: `http://localhost:8000/admin/login.php`
- Email: `admin@example.com`
- Password: `admin123`

**Important:** Change the default password immediately after first login!

## Project Structure

```
TMR/
├── admin/          # Admin panel files
├── assets/         # CSS and JavaScript files
├── includes/       # Shared PHP files (config, auth, header, footer)
├── public/         # Public-facing pages
└── uploads/        # Uploaded images (brands, products)
```

## Troubleshooting

### Database Connection Error
- Verify MySQL/MariaDB is running
- Check database credentials in `includes/config.php`
- Ensure the database exists

### File Upload Issues
- Check `uploads/brands/` and `uploads/products/` directories exist
- Verify write permissions on upload directories

### CSS/JS Not Loading
- Check file paths in `includes/header.php` and `includes/footer.php`
- Ensure assets directory structure is correct

## Features

- Product management (CRUD operations)
- Brand management
- Image uploads for products and brands
- Admin authentication
- Public product/brand browsing
- Search functionality
- WhatsApp integration for product inquiries

