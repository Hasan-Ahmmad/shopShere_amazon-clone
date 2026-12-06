<?php

// GET THE TEMPORARY MESSAGE, IF ONE EXISTS.
$flash = get_flash();

// GET PRODUCT CATEGORIES.
$categoriesForNav = get_categories($pdo);

// GET THE CURRENT LOGIN STATE AND USER.
$loggedIn = is_logged_in();
$user = current_user();
$admin = is_admin();

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>

    <!-- EXISTING STYLESHEET -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

    <!-- NEW STRUCTURAL DESIGN STYLESHEET -->
    <link rel="stylesheet" href="<?= e(url('assets/css/professional-layout.css')) ?>">

    <!-- LOAD JQUERY -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- LOAD PROJECT JAVASCRIPT -->
    <script defer src="<?= e(url('assets/js/app.js')) ?>"></script>

</head>

<body data-base-url="<?= e(BASE_URL) ?>">

<header class="ss-site-header">

    <div class="ss-header-main">

        <div class="ss-header-inner">

            <!-- BRAND -->
            <a class="ss-brand" href="<?= e(url()) ?>" aria-label="ShopSphere home">
                Shop<span>Sphere</span>
            </a>

            <!-- PRODUCT SEARCH -->
            <form
                class="ss-search"
                action="<?= e(url('products.php')) ?>"
                method="get"
                role="search"
            >
                <span class="ss-search-icon" aria-hidden="true">⌕</span>

                <input
                    type="search"
                    name="q"
                    placeholder="Search for products..."
                    value="<?= e($_GET['q'] ?? '') ?>"
                    aria-label="Search products"
                >

                <button type="submit">Search</button>
            </form>

            <!-- ACCOUNT ACTIONS -->
            <nav class="ss-account-nav" aria-label="Account navigation">

                <?php if ($loggedIn): ?>

                    <div class="ss-user-greeting">
                        <span class="ss-user-label">SIGNED IN AS</span>
                        <strong><?= e($user['name']) ?></strong>
                    </div>

                    <a href="<?= e(url('orders.php')) ?>">My orders</a>

                    <?php if ($admin): ?>
                        <a href="<?= e(url('admin/index.php')) ?>">Admin</a>
                    <?php endif; ?>

                    <a href="<?= e(url('logout.php')) ?>">Logout</a>

                <?php else: ?>

                    <a href="<?= e(url('login.php')) ?>">Sign in</a>

                    <a class="ss-register-link" href="<?= e(url('register.php')) ?>">
                        Create account
                    </a>

                <?php endif; ?>

                <a class="ss-cart-link" href="<?= e(url('cart.php')) ?>">
                    <span aria-hidden="true">▢</span>
                    <span>Cart</span>
                    <b id="cart-count"><?= cart_count($pdo) ?></b>
                </a>

            </nav>

        </div>

    </div>


    <!-- CATEGORY NAVIGATION -->
    <div class="ss-category-navigation">

        <nav class="ss-category-inner" aria-label="Product categories">

            <a class="ss-all-products-link" href="<?= e(url('products.php')) ?>">
                Browse all
            </a>

            <?php foreach ($categoriesForNav as $category): ?>

                <a href="<?= e(url('products.php?category=' . (int) $category['id'])) ?>">
                    <?= e($category['name']) ?>
                </a>

            <?php endforeach; ?>

        </nav>

    </div>

</header>


<main class="ss-main container">

    <!-- FLASH MESSAGE -->
    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>
