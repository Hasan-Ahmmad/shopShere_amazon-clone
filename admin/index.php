<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = 'Admin dashboard';

// GET DASHBOARD STATISTICS

$stats = [
    'products' => (int) $pdo->query(
        'SELECT COUNT(*) FROM products'
    )->fetchColumn(),

    'customers' => (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'customer'"
    )->fetchColumn(),

    'orders' => (int) $pdo->query(
        'SELECT COUNT(*) FROM orders'
    )->fetchColumn(),

    'revenue' => (float) $pdo->query(
        "SELECT COALESCE(SUM(total_amount), 0)
         FROM orders
         WHERE status <> 'cancelled'"
    )->fetchColumn()
];

// GET THE SIX MOST RECENT ORDERS
$recentOrders = $pdo->query(
    'SELECT o.id, o.total_amount, o.status, o.created_at, u.name
     FROM orders o
     JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC
     LIMIT 6'
)->fetchAll();

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">CONTROL CENTER</p>
        <h1>Admin dashboard</h1>
        <p class="muted">Manage the ShopSphere store.</p>
    </div>
</div>

<div class="admin-nav">
    <a class="active" href="<?= e(url('admin/index.php')) ?>">Overview</a>
    <a href="<?= e(url('admin/products.php')) ?>">Products</a>
    <a href="<?= e(url('admin/categories.php')) ?>">Categories</a>
    <a href="<?= e(url('admin/orders.php')) ?>">Orders</a>
    <a href="<?= e(url('admin/customers.php')) ?>">Customers</a>
    <a href="<?= e(url('admin/reports.php')) ?>">Monthly Reports</a>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <span>Products</span>
        <strong><?= $stats['products'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Customers</span>
        <strong><?= $stats['customers'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Orders</span>
        <strong><?= $stats['orders'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Recorded revenue</span>
        <strong><?= money($stats['revenue']) ?></strong>
    </div>

</div>

<div class="panel">
    <h2>Recent orders</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($recentOrders as $order): ?>

                    <tr>
                        <td>
                            <a href="<?= e(url('order.php?id=' . $order['id'])) ?>">
                                #<?= (int) $order['id'] ?>
                            </a>
                        </td>

                        <td>
                            <?= e($order['name']) ?>
                        </td>

                        <td>
                            <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                        </td>

                        <td>
                            <?= money($order['total_amount']) ?>
                        </td>

                        <td>
                            <?= e(ucfirst($order['status'])) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>