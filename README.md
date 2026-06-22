# CGlobe - Complete Coupon Selling Marketplace

CGlobe is a full-stack web application built for buying and selling discount coupons. It features a modern glassmorphism design, secure role-based access control, and dedicated dashboards for Customers, Sellers, and Administrators.

## Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend:** PHP 8+ (PDO)
- **Database:** MySQL
- **Architecture:** Custom MVC-like structure

## Features

### For Customers (Buyers)
- Browse and search coupons with advanced filters.
- Purchase coupons using a simulated payment gateway.
- Add coupons to Wishlist.
- View Order History and rate sellers.
- Expiry alerts for purchased coupons.

### For Sellers
- Add new coupon listings with images and predefined platforms.
- Manage active coupons (Edit/Delete).
- View sales analytics (Revenue, Sold count, Active listings).
- Track upcoming coupon expirations.

### For Administrators
- Dashboard with interactive charts (Chart.js) for sales and user metrics.
- Manage users (Block/Unblock/Delete).
- Verify and approve/reject pending coupon listings.
- Manage predefined Platforms and Categories.

### Security
- Password Hashing (`password_hash`)
- CSRF Protection on all forms
- Prepared Statements (PDO) to prevent SQL Injection
- Input sanitization and validation
- Secure Session Management

## Installation Guide (XAMPP)

1. **Clone or Extract** the project folder `Coupon Selling` into your XAMPP `htdocs` directory (`C:\xampp\htdocs\Coupon Selling`).
2. **Start** Apache and MySQL from the XAMPP Control Panel.
3. **Database Setup**:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Create a new database named `cglobe` (optional, the script handles it, but good practice).
   - Import the `database/cglobe.sql` file provided in this project folder. This will create all required tables and insert default data.
4. **Access the Application**:
   - Open your browser and navigate to `http://localhost/Coupon%20Selling`
5. **Default Admin Login**:
   - Email: `admin@cglobe.com`
   - Password: `admin123`

## Directory Structure
- `admin/`: Admin dashboard and management scripts.
- `assets/`: Custom CSS (`style.css`), JS, and Images.
- `buyer/`: Customer dashboard, wishlist, and orders.
- `database/`: Contains the initial MySQL dump (`cglobe.sql`).
- `includes/`: Core components like DB connection (`db.php`), authentication (`auth.php`), and functions (`functions.php`), plus header/footer.
- `seller/`: Seller dashboard and coupon management.
- `uploads/`: Directory for uploaded coupon images.

## Note on Email & Payment Simulation
- **Forgot Password**: The system simulates email sending and displays the reset link directly on the screen for testing purposes.
- **Payment**: The checkout process uses a mock payment gateway. Clicking "Pay" will automatically process the transaction and generate an order.
