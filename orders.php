<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pageTitle = 'My orders';

// GET ALL ORDERS OF THE CURRENT USER

$stmt = $pdo->prepare(
    'SELECT * FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC'
);

$stmt->execute([current_user()['id']]);
$orders = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">YOUR ACCOUNT</p>
        <h1>My orders</h1>
    </div>
</div>

<?php if (!$orders): ?>

    <div class="empty-state">
        <h2>No orders yet</h2>

        <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">
            Start shopping
        </a>
    </div>

<?php else: ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($orders as $order): ?>

                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>

                        <td>
                            <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                        </td>

                        <td>
                            <?= money($order['total_amount']) ?>
                        </td>

                        <td>
                            <?= e($order['payment_method']) ?>
                        </td>

                        <td>
                            <span class="status status-<?= e($order['status']) ?>">
                                <?= e(ucfirst($order['status'])) ?>
                            </span>
                        </td>

                        <td>
                            <a href="<?= e(url('order.php?id=' . $order['id'])) ?>">
                                View details
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>