# ShopSphere - Code Reading Guide

This guide explains where to start when learning the project. The website keeps its existing features and uses PHP, MySQL, HTML, CSS, JavaScript, jQuery and AJAX.

## Recommended reading order

1. `config/config.php` - database connection and common settings.
2. `includes/functions.php` - helper functions used by many pages.
3. `includes/header.php` and `includes/footer.php` - shared page layout.
4. `index.php` - home page and featured products.
5. `products.php` and `product.php` - product list and product details.
6. `register.php`, `login.php` and `logout.php` - account features.
7. `cart.php` and `checkout.php` - cart and order placement.
8. `assets/js/app.js` - jQuery events and AJAX requests from the browser.
9. `ajax/` - PHP files that receive AJAX requests.
10. `admin/` - pages used by the administrator.
11. `database/amazon_clone.sql` - database tables and sample data.

## How the jQuery and AJAX cart flow works

1. A customer clicks an **Add to cart** button on a product card or product page.
2. `assets/js/app.js` catches that click using jQuery.
3. jQuery sends the product ID, quantity and security token to `ajax/add_to_cart.php`.
4. `ajax/add_to_cart.php` checks the login, product status and available stock.
5. PHP inserts a new cart row or updates the existing cart row in MySQL.
6. PHP returns a JSON response. jQuery reads it and updates the cart count without refreshing the page.

## Folder overview

- `admin/` - product, category, customer, order and dashboard pages.
- `ajax/` - endpoints called in the background by jQuery.
- `assets/css/` - website appearance and responsive layout.
- `assets/js/` - browser-side interactions.
- `config/` - database and application configuration.
- `database/` - SQL setup file.
- `includes/` - reusable PHP functions and shared page parts.
- `uploads/` - product images uploaded by an administrator.

## Important note

The code has been reformatted and annotated to make it easier to read. Keep the SQL queries, form field names, file paths and AJAX response names consistent when making changes, because other parts of the project depend on them.
