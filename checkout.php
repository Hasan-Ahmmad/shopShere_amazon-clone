<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pageTitle = 'Checkout';

$user = current_user();


//  GET THE CUSTOMER'S CART ITEMS

$items = get_cart_items($pdo, (int) $user['id']);

if (!$items) {
    set_flash('Your cart is empty.', 'warning');
    redirect('cart.php');
}


//  CALCULATE THE CART SUBTOTAL

$subtotal = 0;

foreach ($items as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}


//  INITIALIZE FORM DATA AND ERRORS

$errors = [];

$address = $user['address'] ?? '';


//  PROCESS THE CHECKOUT FORM

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $address = trim($_POST['shipping_address'] ?? '');

    if ($address === '') {
        $errors[] = 'Delivery address is required.';
    }


    //  CREATE THE ORDER IF VALIDATION PASSES

    if (!$errors) {

        try {

            // Start a database transaction.
            $pdo->beginTransaction();


            // Get the latest cart and product information.
            $locked = $pdo->prepare(
                'SELECT
                    p.id,
                    p.name,
                    p.price,
                    p.stock,
                    ci.quantity
                 FROM cart_items ci
                 JOIN products p ON p.id = ci.product_id
                 WHERE ci.user_id = ?
                 FOR UPDATE'
            );

            $locked->execute([$user['id']]);

            $fresh = $locked->fetchAll();


            if (!$fresh) {
                throw new RuntimeException('Your cart is empty.');
            }


            //  VALIDATE STOCK AND CALCULATE TOTAL

            $total = 0;

            foreach ($fresh as $row) {

                if ((int) $row['quantity'] > (int) $row['stock']) {

                    throw new RuntimeException(
                        'Not enough stock for ' . $row['name'] .
                        '. Please update your cart.'
                    );

                }

                $total += (float) $row['price'] * (int) $row['quantity'];

            }


            //  INSERT THE MAIN ORDER

            $order = $pdo->prepare(
                "INSERT INTO orders
                    (user_id, total_amount, shipping_address, payment_method, status)
                 VALUES
                    (?, ?, ?, 'Cash on Delivery', 'pending')"
            );

            $order->execute([
                $user['id'],
                $total,
                $address
            ]);

            $orderId = (int) $pdo->lastInsertId();


            //  PREPARE ORDER ITEM AND STOCK QUERIES

            $orderItem = $pdo->prepare(
                'INSERT INTO order_items
                    (order_id, product_id, product_name, unit_price, quantity)
                 VALUES (?, ?, ?, ?, ?)'
            );


            $stockUpdate = $pdo->prepare(
                'UPDATE products
                 SET stock = stock - ?
                 WHERE id = ? AND stock >= ?'
            );


            //  SAVE ORDER ITEMS AND REDUCE STOCK

            foreach ($fresh as $row) {

                // Save this product in the order_items table.
                $orderItem->execute([
                    $orderId,
                    $row['id'],
                    $row['name'],
                    $row['price'],
                    $row['quantity']
                ]);


                // Reduce the product's available stock.
                $stockUpdate->execute([
                    $row['quantity'],
                    $row['id'],
                    $row['quantity']
                ]);


                if ($stockUpdate->rowCount() !== 1) {

                    throw new RuntimeException(
                        'Stock changed while placing your order. Please try again.'
                    );

                }

            }


            //  CLEAR THE CUSTOMER'S CART

            $clear = $pdo->prepare(
                'DELETE FROM cart_items WHERE user_id = ?'
            );

            $clear->execute([$user['id']]);

            //  CONFIRM THE TRANSACTION

            $pdo->commit();


            // Show success message and redirect.
            set_flash('Your order has been placed successfully.');

            redirect('order.php?id=' . $orderId);


        } catch (Throwable $ex) {

            // Undo database changes if anything failed.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($ex instanceof PDOException) {
                $errors[] = 'Could not place your order. Please try again.';
            } else {
                $errors[] = $ex->getMessage();
            }

        }

    }

}


//  DISPLAY THE CHECKOUT PAGE

require __DIR__ . '/includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">ALMOST THERE</p>
        <h1>Checkout</h1>
    </div>
</div>


<?php if ($errors): ?>

    <div class="alert alert-danger">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php endif; ?>


<div class="checkout-layout">

    <form method="post" class="panel form-stack">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <h2>Delivery information</h2>

        <label>
            Full name
            <input value="<?= e($user['name']) ?>" disabled>
        </label>

        <label>
            Email
            <input value="<?= e($user['email']) ?>" disabled>
        </label>

        <label>
            Delivery address
            <textarea
                name="shipping_address"
                rows="4"
                required
            ><?= e($address) ?></textarea>
        </label>


        <h3>Payment method</h3>

        <div class="payment-option">
            <strong>Cash on Delivery</strong>
            <span class="muted">Pay when your order arrives.</span>
        </div>


        <button class="btn btn-primary btn-block">
            Place order · <?= money($subtotal) ?>
        </button>

    </form>


    <aside class="summary-card">

        <h2>Your order</h2>

        <?php foreach ($items as $item): ?>

            <div class="summary-line">

                <span>
                    <?= e($item['name']) ?> × <?= (int) $item['quantity'] ?>
                </span>

                <strong>
                    <?= money(
                        (float) $item['price'] * (int) $item['quantity']
                    ) ?>
                </strong>

            </div>

        <?php endforeach; ?>


        <hr>

        <div class="summary-line">
            <strong>Total</strong>

            <strong class="price">
                <?= money($subtotal) ?>
            </strong>
        </div>

    </aside>

</div>


<?php require __DIR__ . '/includes/footer.php'; ?>