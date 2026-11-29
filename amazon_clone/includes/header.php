<?php
$flash = get_flash();
$categoriesForNav = get_categories($pdo);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script defer src="<?= e(url('assets/js/app.js')) ?>"></script>
</head>
<body data-base-url="<?= e(BASE_URL) ?>">
<header class="site-header">
    <div class="topbar container">
        <a class="brand" href="<?= e(url()) ?>">Shop<span>Sphere</span></a>
        <form class="search-form" action="<?= e(url('products.php')) ?>" method="get">
            <input type="search" name="q" placeholder="Search products..." value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Search">Search</button>
        </form>
        <nav class="account-nav">
            <?php if (is_logged_in()): ?>
                <span class="welcome">Hi, <?= e(current_user()['name']) ?></span>
                <a href="<?= e(url('orders.php')) ?>">My orders</a>
                <?php if (is_admin()): ?><a href="<?= e(url('admin/index.php')) ?>">Admin</a><?php endif; ?>
                <a href="<?= e(url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Sign in</a>
                <a href="<?= e(url('register.php')) ?>">Register</a>
            <?php endif; ?>
            <a class="cart-link" href="<?= e(url('cart.php')) ?>">Cart <b id="cart-count"><?= cart_count($pdo) ?></b></a>
        </nav>
    </div>
    <div class="category-bar">
        <div class="container category-links">
            <a href="<?= e(url('products.php')) ?>">All products</a>
            <?php foreach ($categoriesForNav as $category): ?>
                <a href="<?= e(url('products.php?category=' . $category['id'])) ?>"><?= e($category['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</header>
<main class="container main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
