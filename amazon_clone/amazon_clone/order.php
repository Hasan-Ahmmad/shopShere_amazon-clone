<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

require_login();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

// Find the order. Customers can view only their own orders; admins can view all.
$sql = 'SELECT o.*, u.name
        FROM orders o
        JOIN users u ON u.id = o.user_id
        WHERE o.id = ?';
$queryParameters = [$orderId];

if (!is_admin()) {
    $sql .= ' AND o.user_id = ?';
    $queryParameters[] = current_user()['id'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($queryParameters);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$itemQuery = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemQuery->execute([$orderId]);
$orderItems = $itemQuery->fetchAll();

$pageTitle = 'Order #' . $orderId;
require __DIR__ . '/includes/header.php';
?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">ORDER CONFIRMATION</p>
        <h1>Order #<?= (int) $order['id'] ?></h1>
        <p class="muted">
            Placed <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?>
        </p>
    </div>

    <span class="status status-<?= e($order['status']) ?>">
        <?= e(ucfirst($order['status'])) ?>
    </span>
</div>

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
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= money($item['unit_price']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="order-total">
        Order total: <strong><?= money($order['total_amount']) ?></strong>
    </div>

    <h3>Delivery address</h3>
    <p><?= nl2br(e($order['shipping_address'])) ?></p>
    <p>Payment: <?= e($order['payment_method']) ?></p>
</div>

<a class="btn btn-outline" href="<?= e(url('orders.php')) ?>">Back to my orders</a>

<?php require __DIR__ . '/includes/footer.php'; ?>
