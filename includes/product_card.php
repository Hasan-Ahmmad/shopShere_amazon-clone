<?php

// Get product information.
$productId = (int) $product['id'];
$productName = $product['name'];
$productImage = $product['image'];
$productPrice = $product['price'];
$productStock = (int) $product['stock'];

// Create the product details page URL.
$productUrl = url('product.php?id=' . $productId);

// Check whether an image exists.
$hasImage = !empty($productImage);

// Check whether the product is available.
$isOutOfStock = $productStock < 1;

?>

<article class="product-card">

    <!-- Product image -->
    <a class="product-image" href="<?= e($productUrl) ?>">

        <?php if ($hasImage): ?>

            <img
                src="<?= e(url('uploads/' . $productImage)) ?>"
                alt="<?= e($productName) ?>"
            >

        <?php else: ?>

            <div class="image-placeholder">
                No image
            </div>

        <?php endif; ?>

    </a>


    <!-- Product information -->
    <div class="product-card-body">

        <!-- Product name -->
        <a class="product-name" href="<?= e($productUrl) ?>">
            <?= e($productName) ?>
        </a>


        <!-- Product price -->
        <div class="price">
            <?= money($productPrice) ?>
        </div>


        <!-- Product category -->
        <div class="muted small">
            <?= e($product['category_name'] ?? '') ?>
        </div>


        <!-- Add to cart button -->
        <button
            class="btn btn-primary add-to-cart"
            data-product-id="<?= $productId ?>"
            <?= $isOutOfStock ? 'disabled' : '' ?>
        >

            <?php if ($isOutOfStock): ?>

                Out of stock

            <?php else: ?>

                Add to cart

            <?php endif; ?>

        </button>

    </div>

</article>
