# Jeannhella's Cafe Ordering System

A complete cafe ordering system built with PHP, MySQL, and Bootstrap. Features admin product management, staff order processing, and customer ordering without login requirements.

## Features

### For Customers
- Browse cafe menu with beautiful UI
- Add items to cart with quantities
- Place orders with delivery information
- No login required for ordering

### For Staff
- Login to access staff dashboard
- View and process customer orders
- Update order status (pending → preparing → ready → completed)
- Manage order queue

### For Admins
- Full user management (add/edit staff)
- Product management (add/edit products with prices)
- View system statistics
- Access to all staff functions

## Installation

1. **Setup XAMPP/WAMP**
   - Install XAMPP or WAMP server
   - Start Apache and MySQL services

2. **Database Setup**
   - Place the project files in `C:\xampp\htdocs\Activity\`
   - Open browser and go to: `http://localhost/Activity/setup.php`
   - This will create the database and tables automatically

3. **Default Admin Account**
   - Username: `admin`
   - Password: `admin123`

## Usage

### Customer Ordering
1. Visit `http://localhost/Activity/` or `http://localhost/Activity/coffee_menu.php`
2. Browse the menu items
3. Enter quantities for desired items
4. Fill in delivery information (name, phone, address)
5. Click "Place Order"

### Staff Login
1. Click "Staff Login" on the menu page
2. Use staff credentials (created by admin)
3. View and update order statuses

### Admin Login
1. Use admin credentials (admin/admin123)
2. Access admin dashboard for full management

## File Structure

- `index.php` - Main entry point (redirects to menu)
- `coffee_menu.php` - Customer menu and ordering
- `admin_dashboard.php` - Admin control panel
- `staff_orders.php` - Staff order management
- `products.php` - Product management
- `add_product.php` / `edit_product.php` - Product CRUD
- `add_staff.php` - Staff creation
- `login.php` / `login.html` - Authentication
- `setup.php` - Database initialization
- `db_connect.php` - Database connection
- `process_order.php` - Order processing
- `update_order.php` - Order status updates

## Database Schema

- `users` - User accounts (admin, staff, customers)
- `products` - Cafe menu items
- `orders` - Customer orders
- `order_items` - Individual order line items

## Security Features

- Password hashing with bcrypt
- Session management
- Input validation and sanitization
- Role-based access control
- SQL injection prevention with prepared statements

## Technologies Used

- **Backend**: PHP 7+
- **Database**: MySQL
- **Frontend**: Bootstrap 5, HTML5, CSS3
- **Icons**: Bootstrap Icons
- **Fonts**: Google Fonts (Poppins, Playfair Display)

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Troubleshooting

### Database Connection Issues
- Ensure MySQL is running
- Check credentials in `db_connect.php`
- Verify database name matches

### Permission Issues
- Ensure PHP has write permissions for session files
- Check file permissions on uploaded images

### Missing Images
- Place product images in the `images/` directory
- Update image URLs in product management

## License

This project is for educational purposes. Modify and use as needed.