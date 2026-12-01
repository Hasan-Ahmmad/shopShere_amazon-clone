
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

require_login();


// GET THE ORDER ID FROM THE URL
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;


// PREPARE THE ORDER QUERY
$sql = '
    SELECT
        o.*,
        u.name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.id = ?
';

$queryParameters = [$orderId];


// CUSTOMERS CAN ONLY VIEW THEIR OWN ORDERS
if (!is_admin()) {

    $sql .= ' AND o.user_id = ?';

    $queryParameters[] = current_user()['id'];

}


// EXECUTE THE ORDER QUERY
$stmt = $pdo->prepare($sql);

$stmt->execute($queryParameters);

$order = $stmt->fetch();


// CHECK WHETHER THE ORDER EXISTS
if (!$order) {

    http_response_code(404);

    exit('Order not found.');

}


// RETRIEVE THE ORDER ITEMS
$itemQuery = $pdo->prepare(
    'SELECT *
     FROM order_items
     WHERE order_id = ?'
);

$itemQuery->execute([$orderId]);

$orderItems = $itemQuery->fetchAll();


// SET THE PAGE TITLE
$pageTitle = 'Order #' . $orderId;

require __DIR__ . '/includes/header.php';

?>


<!-- DISPLAY ORDER INFORMATION -->

<div class="page-title-row">

    <div>

        <p class="eyebrow">ORDER CONFIRMATION</p>

        <h1>
            Order #<?= (int) $order['id'] ?>
        </h1>

        <p class="muted">
            Placed
            <?= e(date(
                'd M Y, h:i A',
                strtotime($order['created_at'])
            )) ?>
        </p>

    </div>


    <span class="status status-<?= e($order['status']) ?>">
        <?= e(ucfirst($order['status'])) ?>
    </span>

</div>


<!-- DISPLAY ORDERED PRODUCTS -->

<div class="panel">

    <h2>Items</h2>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Product</th>
                    <th>Unit price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>

            </thead>


            <tbody>

                <?php foreach ($orderItems as $item): ?>

                    <tr>

                        <td>
                            <?= e($item['product_name']) ?>
                        </td>

                        <td>
                            <?= money($item['unit_price']) ?>
                        </td>

                        <td>
                            <?= (int) $item['quantity'] ?>
                        </td>

                        <td>
                            <?= money(
                                (float) $item['unit_price'] *
                                (int) $item['quantity']
                            ) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>


    <!-- DISPLAY ORDER TOTAL -->

    <div class="order-total">

        Order total:

        <strong>
            <?= money($order['total_amount']) ?>
        </strong>

    </div>


    <!-- DISPLAY DELIVERY AND PAYMENT DETAILS -->

    <h3>Delivery address</h3>

    <p>
        <?= nl2br(e($order['shipping_address'])) ?>
    </p>

    <p>
        Payment:
        <?= e($order['payment_method']) ?>
    </p>


    <!-- DOWNLOAD PAYMENT SLIP -->

    <?php if (!is_admin()): ?>

        <a
            class="btn btn-primary"
            href="<?= e(url(
                'download_payment_slip.php?id=' . (int) $order['id']
            )) ?>"
        >
            Download Payment Slip (PDF)
        </a>

    <?php endif; ?>

</div>


<!-- BACK TO ORDER HISTORY -->

<a class="btn btn-outline" href="<?= e(url('orders.php')) ?>">
    Back to my orders
</a>


<?php require __DIR__ . '/includes/footer.php'; ?>
