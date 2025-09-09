# OFA Clothing - E-commerce Website

A modern e-commerce website for a clothing brand called OFA, built with PHP, MySQL, HTML, CSS, and JavaScript.

## Setup Instructions

### Database Setup
1. Make sure your XAMPP server is running (Apache and MySQL).
2. Open phpMyAdmin by navigating to http://localhost/phpmyadmin
3. Create a new database named `ofa_clothing`
4. Import the `database.sql` file from the root directory of this project

### Website Setup
1. Clone or extract this project to your XAMPP htdocs folder (e.g., `C:\xampp\htdocs\OFA\`)
2. Navigate to http://localhost/OFA/ in your web browser
3. The website should automatically redirect you to the admin login page

### Admin Access
To create a default admin account:
1. Go to http://localhost/OFA/admin/setup.php
2. This will create a default admin account with:
   - Username: admin
   - Password: admin123
3. You will be able to log in to the admin panel using these credentials
4. **Important:** Change these default credentials in a production environment

## Features

### Admin Panel
- Dashboard with key statistics
- Product management (add, edit, delete products)
- Category and subcategory management
- Product variants (sizes, colors)
- Image upload for products
- Discount management for products

### Front-end (Coming Soon)
- User registration and login
- Product browsing by categories
- Product details with variants
- Shopping cart functionality
- Checkout process
- User profile and order history

## Security Notes
- Change the default admin credentials immediately
- Update database connection settings in includes/config.php for production use
- Implement HTTPS for secure data transmission in production

## Credits
- Developer: [Your Name]
- Framework: Custom PHP
- Front-end: HTML, CSS, JavaScript, jQuery
- Database: MySQL
- Server: XAMPP

## License
This project is licensed under the MIT License. 