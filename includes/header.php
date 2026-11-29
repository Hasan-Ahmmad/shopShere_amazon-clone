<?php

// Get the temporary message, if one exists.
$flash = get_flash();

// Get all product categories from the database.
$categoriesForNav = get_categories($pdo);

// Check whether a user is logged in.
$loggedIn = is_logged_in();

// Get the current user's information.
$user = current_user();

// Check whether the current user is an administrator.
$admin = is_admin();

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?>
    </title>

    <!-- Connect CSS -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

    <!-- Load jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Load our JavaScript -->
    <script defer src="<?= e(url('assets/js/app.js')) ?>"></script>

</head>

<body data-base-url="<?= e(BASE_URL) ?>">

<header class="site-header">

    <div class="topbar container">

        <!-- ShopSphere logo -->
        <a class="brand" href="<?= e(url()) ?>">
            Shop<span>Sphere</span>
        </a>


        <!-- Product search form -->
        <form
            class="search-form"
            action="<?= e(url('products.php')) ?>"
            method="get"
        >

            <input
                type="search"
                name="q"
                placeholder="Search products..."
                value="<?= e($_GET['q'] ?? '') ?>"
            >

            <button type="submit" aria-label="Search">
                Search
            </button>

        </form>


        <!-- Account navigation -->
        <nav class="account-nav">

            <?php if ($loggedIn): ?>

                <span class="welcome">
                    Hi, <?= e($user['name']) ?>
                </span>

                <a href="<?= e(url('orders.php')) ?>">
                    My orders
                </a>

                <?php if ($admin): ?>

                    <a href="<?= e(url('admin/index.php')) ?>">
                        Admin
                    </a>

                <?php endif; ?>

                <a href="<?= e(url('logout.php')) ?>">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= e(url('login.php')) ?>">
                    Sign in
                </a>

                <a href="<?= e(url('register.php')) ?>">
                    Register
                </a>

            <?php endif; ?>


            <!-- Shopping cart -->
            <a class="cart-link" href="<?= e(url('cart.php')) ?>">

                Cart

                <b id="cart-count">
                    <?= cart_count($pdo) ?>
                </b>

            </a>

        </nav>

    </div>


    <!-- Product category navigation -->
    <div class="category-bar">

        <div class="container category-links">

            <a href="<?= e(url('products.php')) ?>">
                All products
            </a>

            <?php foreach ($categoriesForNav as $category): ?>

                <a href="<?= e(url('products.php?category=' . $category['id'])) ?>">
                    <?= e($category['name']) ?>
                </a>

            <?php endforeach; ?>

        </div>

    </div>

</header>


<!-- Main page content starts here -->
<main class="container main-content">


    <!-- Display temporary messages -->
    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">

            <?= e($flash['message']) ?>

        </div>

    <?php endif; ?>
