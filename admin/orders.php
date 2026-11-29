<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

// ALLOWED ORDER STATUSES
$allowed = [
    'pending',
    'confirmed',
    'shipped',
    'delivered',
    'cancelled'
];

// HANDLE STATUS UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $id = (int) ($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (in_array($status, $allowed, true)) {

        // GET CURRENT ORDER STATUS
        $stmt = $pdo->prepare(
            'SELECT status FROM orders WHERE id = ?'
        );

        $stmt->execute([$id]);

        $old = $stmt->fetchColumn();

        if ($old !== false) {

            // PREVENT REACTIVATING CANCELLED ORDERS
            if ($old === 'cancelled' && $status !== 'cancelled') {

                set_flash(
                    'A cancelled order cannot be reactivated.',
                    'warning'
                );

                redirect('admin/orders.php');
            }

            // CHECK WHETHER THE ORDER CAN BE CANCELLED
            if (
                $status === 'cancelled' &&
                !in_array($old, ['pending', 'confirmed'], true)
            ) {

                set_flash(
                    'Only pending or confirmed orders can be cancelled.',
                    'warning'
                );

                redirect('admin/orders.php');
            }

            try {

                $pdo->beginTransaction();

                // RESTORE PRODUCT STOCK
                if ($status === 'cancelled' && $old !== 'cancelled') {

                    $items = $pdo->prepare(
                        'SELECT product_id, quantity
                         FROM order_items
                         WHERE order_id = ?'
                    );

                    $items->execute([$id]);

                    $restore = $pdo->prepare(
                        'UPDATE products
                         SET stock = stock + ?
                         WHERE id = ?'
                    );

                    foreach ($items->fetchAll() as $item) {

                        if ($item['product_id']) {

                            $restore->execute([
                                $item['quantity'],
                                $item['product_id']
                            ]);
                        }
                    }
                }

                // UPDATE ORDER STATUS
                $update = $pdo->prepare(
                    'UPDATE orders SET status = ? WHERE id = ?'
                );

                $update->execute([$status, $id]);

                $pdo->commit();

                set_flash('Order status updated.');

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                set_flash('Could not update order.', 'danger');
            }
        }
    }

    redirect('admin/orders.php');
}

// GET ALL ORDERS
$orders = $pdo->query(
    'SELECT o.*, u.name, u.email
     FROM orders o
     JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC'
)->fetchAll();

$pageTitle = 'Manage orders';

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">FULFILMENT</p>
        <h1>Orders</h1>
    </div>
</div>

<?php require __DIR__ . '/nav.php'; ?>

<div class="table-wrap">

    <table>

        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Update status</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($orders as $o): ?>

                <tr>

                    <td>
                        <a href="<?= e(url('order.php?id=' . $o['id'])) ?>">
                            #<?= (int) $o['id'] ?>
                        </a>
                    </td>

                    <td>
                        <?= e($o['name']) ?>
                        <br>
                        <small><?= e($o['email']) ?></small>
                    </td>

                    <td>
                        <?= e(date('d M Y', strtotime($o['created_at']))) ?>
                    </td>

                    <td>
                        <?= money($o['total_amount']) ?>
                    </td>

                    <td>
                        <?= e(ucfirst($o['status'])) ?>
                    </td>

                    <td>

                        <form method="post" class="inline-form">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="order_id"
                                value="<?= (int) $o['id'] ?>"
                            >

                            <select name="status">

                                <?php foreach ($allowed as $s): ?>

                                    <option
                                        value="<?= e($s) ?>"
                                        <?= $o['status'] === $s ? 'selected' : '' ?>
                                    >
                                        <?= e(ucfirst($s)) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button class="btn btn-small btn-outline">
                                Save
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>