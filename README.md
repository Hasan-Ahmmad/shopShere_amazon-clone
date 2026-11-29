# ShopSphere — A amazon clone website for Web Programming course

ShopSphere is an Amazon-inspired, beginner-readable e-commerce course project. It uses PHP, MySQL, HTML, CSS, JavaScript, jQuery and AJAX.

## Included features

- Customer registration, login, logout and PHP sessions
- Product catalogue, product details, search, category/price filters and sorting
- AJAX add-to-cart and live search suggestions
- Cart quantity updates and item removal
- Checkout with Cash on Delivery
- Order history and order details
- Admin dashboard, product CRUD, category management, order status management and customer list
- PDO prepared statements, password hashing, CSRF tokens, output escaping and server-side role checks

## Requirements

- XAMPP (Apache, PHP, MySQL)
- A modern browser
- VS Code (optional)

## Installation

1. Extract the `amazon_clone` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Choose **Import**, select `database/amazon_clone.sql`, and run the import.
5. Open `config/config.php`. The default XAMPP database settings are:
   - host: `localhost`
   - database: `amazon_clone`
   - username: `root`
   - password: empty
6. Confirm `BASE_URL` in `config/config.php` is `/amazon_clone`.
7. Visit `http://localhost/amazon_clone/`.
8. Register a normal account.
9. To make that account the administrator, open phpMyAdmin's SQL tab and run the following, replacing the email:
   ```sql
   USE amazon_clone;
   UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
   ```
10. Sign out and sign back in. The Admin link should appear in the navigation.
