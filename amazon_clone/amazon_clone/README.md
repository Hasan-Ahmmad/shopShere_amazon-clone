# ShopSphere — PHP & MySQL E-commerce Course Project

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

- XAMPP (Apache, PHP 8.1+ recommended, MySQL/MariaDB)
- A modern browser
- VS Code (optional)

## Installation

1. Extract the `amazon_clone` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. For a fresh setup, choose **Import**, select `database/amazon_clone.sql`, and run the import. This full setup script recreates the tables, so do not run it over a database containing data you want to keep.
5. If you already have the database and only want to attach the bundled sample images, open the SQL tab and run `database/update_sample_product_images.sql` instead.
6. Open `config/config.php`. The default XAMPP database settings are:
   - host: `localhost`
   - database: `amazon_clone`
   - username: `root`
   - password: empty
7. Confirm `BASE_URL` in `config/config.php` is `/amazon_clone`.
8. Visit `http://localhost/amazon_clone/`.
9. Register a normal account.
10. To make that account the administrator, open phpMyAdmin's SQL tab and run the following, replacing the email:
   ```sql
   USE amazon_clone;
   UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
   ```
11. Sign out and sign back in. The Admin link should appear in the navigation.

## Important notes

- The SQL import includes sample categories and products, with matching image filenames already assigned in the `products.image` column.
- Ten illustrative sample product images are included in `uploads/`. They are generic demo visuals, not manufacturer-specific product photographs.
- Product images uploaded through the admin form are also stored in `uploads/`; the admin form accepts JPG, PNG and WEBP files up to 2 MB.
- This is a local educational project, not a production-ready marketplace. It does not integrate a real payment gateway, email service, shipping provider or seller marketplace.
- The app loads jQuery from the official jQuery CDN and Google Fonts from Google Fonts, so those visual enhancements need internet access. The main PHP/MySQL features run locally.
- For production hosting, move secrets out of source code, use HTTPS, configure secure cookie settings, add rate limiting and logging, and review all security settings.

## Academic topics demonstrated

HTML forms and semantic structure; CSS layout and responsive design; JavaScript and jQuery events; AJAX and JSON; PHP GET/POST; PHP sessions; PHP functions; PDO and prepared statements; MySQL CRUD, joins, aggregate queries and foreign keys; password hashing; server-side validation; role-based authorization; and database transactions.

## Suggested viva demonstration

1. Register a customer account and log in.
2. Search for a product and apply filters.
3. Open product details and add it to the cart.
4. Change quantity and proceed to checkout.
5. Place a Cash on Delivery order.
6. Open My Orders and show the order detail.
7. Promote a second account to admin using the SQL above.
8. Log in as admin, add a product, add a category, and update an order status.

## Learning the source code

If you are studying the project, start with [README_CODE_GUIDE.md](README_CODE_GUIDE.md). It explains the folder structure, a recommended reading order, and how the jQuery/AJAX cart feature works.
