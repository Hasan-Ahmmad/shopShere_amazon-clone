<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';


// Only logged-in users can access the shopping cart.
require_login();

$pageTitle = 'Shopping cart';


// Get the current user's cart items from the database.
$items = get_cart_items($pdo, (int) current_user()['id']);


// Calculate the cart subtotal.
$total = 0;

foreach ($items as $item) {

    $price = (float) $item['price'];
    $quantity = (int) $item['quantity'];

    $total += $price * $quantity;
}


// Load the common header.
require __DIR__ . '/includes/header.php';

?>


<div class="page-title-row">

    <div>
        <p class="eyebrow">YOUR BASKET</p>
        <h1>Shopping cart</h1>
    </div>

</div>


<?php if (!$items): ?>

    <!-- Displayed when the cart is empty. -->

    <div class="empty-state">

        <h2>Your cart is empty</h2>

        <p>
            Find something you like and add it to your cart.
        </p>

        <a
            class="btn btn-primary"
            href="<?= e(url('products.php')) ?>"
        >
            Browse products
        </a>

    </div>


<?php else: ?>

    <!-- Displayed when the cart contains products. -->

    <div class="cart-layout">

        <div class="cart-items">


            <?php foreach ($items as $item): ?>

                <div class="cart-item">

                    <!-- Product image -->

                    <div class="cart-thumb">

                        <?php if ($item['image']): ?>

                            <img
                                src="<?= e(url('uploads/' . $item['image'])) ?>"
                                alt=""
                            >

                        <?php else: ?>

                            SHOP

                        <?php endif; ?>

                    </div>


                    <!-- Product information -->

                    <div class="cart-item-info">

                        <a href="<?= e(url('product.php?id=' . $item['product_id'])) ?>">
                            <strong><?= e($item['name']) ?></strong>
                        </a>

                        <span class="price">
                            <?= money($item['price']) ?>
                        </span>

                        <span class="muted small">
                            <?= (int) $item['stock'] ?> available
                        </span>


                        <!-- Update and remove actions -->

                        <div class="cart-actions">


                            <!-- Update quantity form -->

                            <form
                                class="cart-update-form"
                                method="post"
                                action="<?= e(url('ajax/cart_action.php')) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="update"
                                >

                                <input
                                    type="hidden"
                                    name="item_id"
                                    value="<?= (int) $item['cart_item_id'] ?>"
                                >

                                <input
                                    type="number"
                                    name="quantity"
                                    min="1"
                                    max="<?= max(1, (int) $item['stock']) ?>"
                                    value="<?= (int) $item['quantity'] ?>"
                                >

                                <button class="btn btn-small btn-outline">
                                    Update
                                </button>

                            </form>


                            <!-- Remove product form -->

                            <form
                                method="post"
                                action="<?= e(url('ajax/cart_action.php')) ?>"
                                class="cart-remove-form"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="remove"
                                >

                                <input
                                    type="hidden"
                                    name="item_id"
                                    value="<?= (int) $item['cart_item_id'] ?>"
                                >

                                <button class="link-button">
                                    Remove
                                </button>

                            </form>

                        </div>

                    </div>


                    <!-- Total price for this product -->

                    <strong>
                        <?= money(
                            (float) $item['price'] * (int) $item['quantity']
                        ) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- Order summary -->

        <aside class="summary-card">

            <h2>Order summary</h2>

            <div class="summary-line">

                <span>Subtotal</span>

                <strong><?= money($total) ?></strong>

            </div>

            <div class="summary-line">

                <span>Delivery</span>

                <span>Calculated at checkout</span>

            </div>

            <hr>

            <a
                class="btn btn-primary btn-block"
                href="<?= e(url('checkout.php')) ?>"
            >
                Proceed to checkout
            </a>

            <a
                class="text-link centered"
                href="<?= e(url('products.php')) ?>"
            >
                Continue shopping
            </a>

        </aside>

    </div>

<?php endif; ?>


<?php require __DIR__ . '/includes/footer.php'; ?>
