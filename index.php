<?php

// 1. Load database configuration and helper functions.
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';


// 2. Set the page title.
$pageTitle = 'Home';


// 3. Retrieve the latest 8 active products from the database.
$sql = '
    SELECT
        p.*,
        c.name AS category_name
    FROM products p

    LEFT JOIN categories c
        ON c.id = p.category_id

    WHERE p.is_active = 1

    ORDER BY p.created_at DESC

    LIMIT 8
';

$featured = $pdo->query($sql)->fetchAll();


// 4. Load the common website header.
require __DIR__ . '/includes/header.php';

?>

<!-- 5. Homepage hero section -->
<section class="hero">

    <div class="hero-copy">

        <p class="eyebrow">
            WELCOME TO SHOPSPHERE
        </p>

        <h1>
            Find what you need.
            <br>
            <span>Love what you get.</span>
        </h1>

        <p>
            Explore everyday essentials, electronics, fashion and more at great prices.
        </p>

        <a class="btn btn-light" href="<?= e(url('products.php')) ?>">
            Explore products
        </a>

    </div>


    <div class="hero-art">

        <div class="hero-circle">
            SMART
            <br>
            SHOPPING
        </div>

    </div>

</section>


<!-- 6. Featured products heading -->
<section class="section-heading">

    <div>

        <p class="eyebrow">
            HANDPICKED FOR YOU
        </p>

        <h2>Featured products</h2>

    </div>

    <a href="<?= e(url('products.php')) ?>">
        View all products →
    </a>

</section>


<!-- 7. Display products -->
<?php if (!empty($featured)): ?>

    <div class="product-grid">

        <?php foreach ($featured as $product): ?>

            <?php
            require __DIR__ . '/includes/product_card.php';
            ?>

        <?php endforeach; ?>

    </div>

<?php else: ?>

    <!-- Display this when there are no products. -->
    <div class="empty-state">

        <h3>No products yet</h3>

        <p>
            Import the sample database or add products from the admin panel.
        </p>

    </div>

<?php endif; ?>


<!-- 8. Shopping benefits -->
<section class="benefits">

    <div>
        <strong>Easy shopping</strong>
        <span>Browse products in one place</span>
    </div>

    <div>
        <strong>Simple checkout</strong>
        <span>Place orders with Cash on Delivery</span>
    </div>

    <div>
        <strong>Order history</strong>
        <span>Keep track of your purchases</span>
    </div>

</section>


<?php

// 9. Load the common website footer.
require __DIR__ . '/includes/footer.php';

?>
