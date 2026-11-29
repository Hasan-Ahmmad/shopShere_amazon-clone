<?php

// 1. Load configuration and helper functions.
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';


// 2. Get the product ID from the URL.

$productId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);


// 3. Retrieve the product from the database.

$sql = '
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.is_active = 1
';

$stmt = $pdo->prepare($sql);

$stmt->execute([$productId ?: 0]);

$product = $stmt->fetch();


// 4. Check whether the product exists.

if (!$product) {

    // Set the HTTP response status to 404.
    http_response_code(404);

    $pageTitle = 'Product not found';

    require __DIR__ . '/includes/header.php';

    ?>

    <div class="empty-state">

        <h2>Product not found</h2>

        <a href="<?= e(url('products.php')) ?>">
            Back to products
        </a>

    </div>

    <?php

    require __DIR__ . '/includes/footer.php';

    // Stop executing the rest of this file.
    exit;
}


// 5. Set the page title and load the header.

$pageTitle = $product['name'];

require __DIR__ . '/includes/header.php';

?>


<!-- 6. Product details layout -->

<div class="detail-layout">


    <!-- Product image -->

    <div class="detail-image">

        <?php if (!empty($product['image'])): ?>

            <img
                src="<?= e(url('uploads/' . $product['image'])) ?>"
                alt="<?= e($product['name']) ?>"
            >

        <?php else: ?>

            <div class="image-placeholder">
                No image available
            </div>

        <?php endif; ?>

    </div>


    <!-- Product information -->

    <div class="detail-info">


        <!-- Category -->

        <p class="eyebrow">
            <?= e($product['category_name'] ?? 'Product') ?>
        </p>


        <!-- Product name -->

        <h1>
            <?= e($product['name']) ?>
        </h1>


        <!-- Product price -->

        <div class="detail-price">
            <?= money($product['price']) ?>
        </div>


        <!-- Product description -->

        <p>
            <?= nl2br(e($product['description'])) ?>
        </p>


        <!-- Stock availability -->

        <p class="<?= (int) $product['stock'] > 0 ? 'stock-ok' : 'stock-out' ?>">

            <?php if ((int) $product['stock'] > 0): ?>

                In stock: <?= (int) $product['stock'] ?>

            <?php else: ?>

                Currently unavailable

            <?php endif; ?>

        </p>


        <!-- Add to cart section -->

        <?php if ((int) $product['stock'] > 0): ?>

            <div class="buy-row">

                <label>
                    Quantity

                    <input
                        id="product-quantity"
                        type="number"
                        min="1"
                        max="<?= (int) $product['stock'] ?>"
                        value="1"
                    >

                </label>


                <button
                    class="btn btn-primary add-to-cart"
                    data-product-id="<?= (int) $product['id'] ?>"
                    data-quantity-input="product-quantity"
                >
                    Add to cart
                </button>

            </div>

        <?php endif; ?>


        <!-- Continue shopping link -->

        <a class="text-link" href="<?= e(url('products.php')) ?>">
            ← Continue shopping
        </a>


    </div>

</div>


<!-- 7. Load the common footer -->

<?php require __DIR__ . '/includes/footer.php'; ?>
