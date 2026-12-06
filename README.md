# S3A3 Construction Supply - E-commerce Platform

A modern e-commerce platform for construction supplies with separate admin and user interfaces.

## 🏗️ Project Structure

```
htdocs/
├── admin/                          # Admin panel files
│   ├── admin-dashboard.php         # Main admin dashboard
│   ├── admin-login.php             # Admin login page
│   ├── admin-orders-table.php      # Orders management
│   ├── admin-sales.php             # Sales reports
│   ├── admin-sales-table.php       # Sales table
│   ├── admin-delete-product.php    # Product deletion
│   ├── admin-product-management.php # Product management
│   ├── order-details.php           # Order details view
│   ├── order-details-sales.php     # Sales order details
│   ├── admin-sales-chart-data.php  # Chart data for sales
│   └── reportGEN/                  # Report generation system
│       ├── index.php               # Report generator
│       ├── exports/                # Generated reports
│       ├── vendor/                 # Composer dependencies
│       └── php/                    # Report PHP files
├── user/                           # User interface files
│   ├── product.php                 # Product catalog
│   ├── cart_actions.php            # Cart operations
│   ├── checkout.php                # Checkout process
│   ├── thank_you.php               # Order confirmation
│   ├── cancel_order.php            # Order cancellation
│   ├── user_panel.php              # User dashboard
│   └── user_edit.php               # User profile editing
├── inc/                            # Shared includes
│   ├── config.php                  # Database configuration
│   ├── session_security.php        # Session management
│   ├── userheader.php              # User header template
│   ├── adminheader.php             # Admin header template
│   ├── defaultheader.php           # Default header
│   ├── footer.php                  # Footer template
│   ├── links.php                   # CSS/JS links
│   └── admin/                      # Admin-specific includes
├── css/                            # Stylesheets
│   ├── product.css                 # Product page styles
│   ├── checkout.css                # Checkout styles
│   ├── auth-forms.css              # Authentication forms
│   └── styles.css                  # General styles
├── assets/                         # Static assets
│   ├── js/                         # JavaScript files
│   │   └── product.js              # Product page functionality
│   ├── bootstrap/                  # Bootstrap framework
│   └── sweetalert/                 # SweetAlert library
├── database/                       # Database-related files
│   ├── db_connect.php              # Database connection (legacy)
│   └── get_product_details.php     # Product details API
├── img/                            # Images
│   └── Products/                   # Product images
├── uploads/                        # User uploads
├── third_party/                    # Third-party libraries
├── index.php                       # Homepage
├── login.php                       # User login
├── register.php                    # User registration
├── logout.php                      # Logout functionality
└── README.md                       # This file
```

## 🚀 Features

### User Features
- **Product Catalog**: Browse products by category with search and filtering
- **Shopping Cart**: Add/remove items with quantity management
- **User Authentication**: Secure login/registration system
- **Order Management**: Place orders, view order history, cancel orders
- **Checkout System**: Multiple payment methods (Cash, GCash)
- **Responsive Design**: Mobile-friendly interface

### Admin Features
- **Dashboard**: Analytics and overview
- **Product Management**: Add, edit, delete products
- **Order Management**: View, update order status, upload proof
- **Sales Reports**: Generate PDF, Excel, CSV reports
- **User Management**: View user information
- **Inventory Management**: Track stock levels

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 5
- **Libraries**: SweetAlert2, Font Awesome
- **Reports**: FPDF, PhpSpreadsheet

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (for report generation)

## 🔧 Installation

1. **Clone/Download** the project to your web server directory
2. **Database Setup**:
   - Create a MySQL database named `s3a3`
   - Import the database schema (contact administrator for schema)
3. **Configuration**:
   - Update `inc/config.php` with your database credentials
   - Ensure proper file permissions for uploads directory
4. **Dependencies**:
   - Run `composer install` in the `admin/reportGEN/` directory
5. **Access**:
   - User interface: `http://localhost/`
   - Admin panel: `http://localhost/admin/admin-login.php`

## 🔐 Security Features

- **Session Security**: Secure session management with timeout
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token-based form protection
- **Password Hashing**: Secure password storage using `password_hash()`

## 📱 Responsive Design

The platform is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones

## 🎨 Customization

### Styling
- Main styles: `css/styles.css`
- Product page: `css/product.css`
- Checkout: `css/checkout.css`
- Auth forms: `css/auth-forms.css`

### Configuration
- Database settings: `inc/config.php`
- Site constants: `inc/config.php`

## 📊 Database Structure

Key tables:
- `users` - User accounts
- `admins` - Admin accounts
- `products` - Product catalog
- `categories` - Product categories
- `orders` - Customer orders
- `order_items` - Order line items
- `cart` - Shopping cart
- `user_addresses` - User shipping addresses

## 🔄 Recent Updates

- **Project Reorganization**: Cleaned up file structure
- **Separated Admin/User**: Organized files into dedicated folders
- **Improved Security**: Enhanced session management
- **Better Error Handling**: Comprehensive error handling
- **Code Cleanup**: Removed unnecessary files and code

## 📞 Support

For technical support or questions, please contact the development team.

## 📄 License

This project is proprietary software. All rights reserved. 