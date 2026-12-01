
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

// CREATE DATE RANGES
$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

$monthStart = date('Y-m-01 00:00:00');
$nextMonthStart = date('Y-m-01 00:00:00', strtotime('first day of next month'));

// GET TODAY'S AND MONTHLY SALES
$stmt = $pdo->prepare(
    "SELECT
        COUNT(CASE
            WHEN created_at >= ? AND created_at < ?
            THEN 1
        END) AS today_orders,

        COALESCE(SUM(CASE
            WHEN created_at >= ? AND created_at < ?
            THEN total_amount
            ELSE 0
        END), 0) AS today_revenue,

        COUNT(CASE
            WHEN created_at >= ? AND created_at < ?
            THEN 1
        END) AS monthly_orders,

        COALESCE(SUM(CASE
            WHEN created_at >= ? AND created_at < ?
            THEN total_amount
            ELSE 0
        END), 0) AS monthly_revenue

     FROM orders
     WHERE status <> 'cancelled'"
);

$stmt->execute([
    $todayStart,
    $tomorrowStart,
    $todayStart,
    $tomorrowStart,
    $monthStart,
    $nextMonthStart,
    $monthStart,
    $nextMonthStart
]);

$salesStats = $stmt->fetch();

// GET DAILY REVENUE FOR THE CURRENT MONTH

$chartStart = date('Y-m-01 00:00:00');
$chartEnd = date('Y-m-01 00:00:00', strtotime('first day of next month'));

$stmt = $pdo->prepare(
    "SELECT
        DATE(created_at) AS sale_date,
        SUM(total_amount) AS daily_revenue
     FROM orders
     WHERE status <> 'cancelled'
       AND created_at >= ?
       AND created_at < ?
     GROUP BY DATE(created_at)
     ORDER BY sale_date ASC"
);

$stmt->execute([$chartStart, $chartEnd]);

$dailySales = $stmt->fetchAll();

$chartLabels = [];
$chartRevenue = [];

foreach ($dailySales as $sale) {
    $chartLabels[] = date('d M', strtotime($sale['sale_date']));
    $chartRevenue[] = (float) $sale['daily_revenue'];
}

// GET ORDER COUNTS BY STATUS

$orderStatuses = $pdo->query(
    "SELECT status, COUNT(*) AS total
     FROM orders
     GROUP BY status"
)->fetchAll();

$statusCounts = [
    'pending' => 0,
    'confirmed' => 0,
    'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0
];

foreach ($orderStatuses as $orderStatus) {
    $statusCounts[$orderStatus['status']] = (int) $orderStatus['total'];
}

// GET THE TOP FIVE BEST-SELLING PRODUCTS

$topProducts = $pdo->query(
    "SELECT
        product_name,
        SUM(quantity) AS total_sold,
        SUM(quantity * unit_price) AS total_revenue
     FROM order_items
     JOIN orders ON orders.id = order_items.order_id
     WHERE orders.status <> 'cancelled'
     GROUP BY product_name
     ORDER BY total_sold DESC
     LIMIT 5"
)->fetchAll();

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

<!-- GENERAL STATISTICS -->
<div class="stats-grid">

    <div class="stat-card">
        <span>Total Products</span>
        <strong><?= $stats['products'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Total Customers</span>
        <strong><?= $stats['customers'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Total Orders</span>
        <strong><?= $stats['orders'] ?></strong>
    </div>

    <div class="stat-card">
        <span>Recorded Revenue</span>
        <strong><?= money($stats['revenue']) ?></strong>
    </div>

</div>

<div class="panel">
    <h2>Daily Revenue — <?= e(date('F Y')) ?></h2>

    <div style="height: 320px;">
        <canvas id="salesChart"></canvas>
    </div>
</div>

<!-- TODAY'S AND MONTHLY STATISTICS -->
<div class="panel">
    <h2>Sales Performance</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <span>Today's Orders</span>
            <strong><?= (int) $salesStats['today_orders'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Today's Revenue</span>
            <strong><?= money($salesStats['today_revenue']) ?></strong>
        </div>

        <div class="stat-card">
            <span>This Month's Orders</span>
            <strong><?= (int) $salesStats['monthly_orders'] ?></strong>
        </div>

        <div class="stat-card">
            <span>This Month's Revenue</span>
            <strong><?= money($salesStats['monthly_revenue']) ?></strong>
        </div>

    </div>
</div>

<!-- RECENT ORDERS -->
<div class="panel">
    <h2>Recent Orders</h2>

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

                <?php if (!$recentOrders): ?>

                    <tr>
                        <td colspan="5">No orders found.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($recentOrders as $order): ?>

                        <tr>
                            <td>
                                <a href="<?= e(url('order.php?id=' . $order['id'])) ?>">
                                    #<?= (int) $order['id'] ?>
                                </a>
                            </td>

                            <td><?= e($order['name']) ?></td>

                            <td>
                                <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                            </td>

                            <td><?= money($order['total_amount']) ?></td>

                            <td><?= e(ucfirst($order['status'])) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartRevenue = <?= json_encode($chartRevenue) ?>;

    const salesChart = document.getElementById('salesChart');

    new Chart(salesChart, {
        type: 'line',

        data: {
            labels: chartLabels,

            datasets: [{
                label: 'Daily Revenue (BDT)',
                data: chartRevenue,
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

<div class="panel">
    <h2>Order Status Overview</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <span>Pending</span>
            <strong><?= $statusCounts['pending'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Confirmed</span>
            <strong><?= $statusCounts['confirmed'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Shipped</span>
            <strong><?= $statusCounts['shipped'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Delivered</span>
            <strong><?= $statusCounts['delivered'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Cancelled</span>
            <strong><?= $statusCounts['cancelled'] ?></strong>
        </div>

    </div>
</div>


<div class="panel">
    <h2>Top-Selling Products</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity Sold</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($topProducts)): ?>

                    <tr>
                        <td colspan="3">No sales data available.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($topProducts as $product): ?>

                        <tr>
                            <td><?= e($product['product_name']) ?></td>
                            <td><?= (int) $product['total_sold'] ?></td>
                            <td><?= money($product['total_revenue']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
