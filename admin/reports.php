
<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = 'Monthly Report';

// GET THE SELECTED MONTH
$selectedMonth = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}

// CREATE MONTH DATE RANGE
$startDate = DateTime::createFromFormat('!Y-m', $selectedMonth);

if (!$startDate || $startDate->format('Y-m') !== $selectedMonth) {
    $selectedMonth = date('Y-m');
    $startDate = DateTime::createFromFormat('!Y-m', $selectedMonth);
}

$endDate = (clone $startDate)->modify('+1 month');

$start = $startDate->format('Y-m-d H:i:s');
$end = $endDate->format('Y-m-d H:i:s');

// GET MONTHLY SALES STATISTICS
$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_revenue
     FROM orders
     WHERE status <> 'cancelled'
       AND created_at >= ?
       AND created_at < ?"
);

$stmt->execute([$start, $end]);
$sales = $stmt->fetch();

// GET TOTAL PRODUCTS SOLD
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity), 0)
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'cancelled'
       AND o.created_at >= ?
       AND o.created_at < ?"
);

$stmt->execute([$start, $end]);
$productsSold = (int) $stmt->fetchColumn();

// GET CURRENT INVENTORY STATISTICS
$inventory = $pdo->query(
    "SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock), 0) AS total_stock,
        SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS out_of_stock
     FROM products
     WHERE is_active = 1"
)->fetch();

// GET TOP FIVE BEST-SELLING PRODUCTS
$stmt = $pdo->prepare(
    "SELECT
        oi.product_name,
        SUM(oi.quantity) AS quantity_sold,
        SUM(oi.quantity * oi.unit_price) AS total_sales
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'cancelled'
       AND o.created_at >= ?
       AND o.created_at < ?
     GROUP BY oi.product_name
     ORDER BY quantity_sold DESC
     LIMIT 5"
);

$stmt->execute([$start, $end]);
$bestSelling = $stmt->fetchAll();

// GET LOW-STOCK PRODUCTS
$lowStockProducts = $pdo->query(
    "SELECT name, stock
     FROM products
     WHERE is_active = 1 AND stock <= 5
     ORDER BY stock ASC
     LIMIT 10"
)->fetchAll();

// GET NEW CUSTOMERS THIS MONTH
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM users
     WHERE role = 'customer'
       AND created_at >= ?
       AND created_at < ?"
);

$stmt->execute([$start, $end]);
$newCustomers = (int) $stmt->fetchColumn();

// FORMAT MONTH NAME
$monthName = $startDate->format('F Y');

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">BUSINESS ANALYTICS</p>
        <h1>Monthly Report</h1>
        <p class="muted"><?= e($monthName) ?></p>
    </div>
</div>

<?php require __DIR__ . '/nav.php'; ?>
<div>
    <a
        class="btn btn-primary"
        href="<?= e(url(
            'admin/download_report.php?month=' . urlencode($selectedMonth)
        )) ?>"
    >
        Download Monthly Report (PDF)
    </a>
</div>

<!-- MONTH SELECTOR -->
<div class="panel">
    <h2>Select Report Month</h2>

    <form method="get" class="inline-form">
        <input
            type="month"
            name="month"
            value="<?= e($selectedMonth) ?>"
            required
        >

        <button class="btn btn-primary">
            Generate Report
        </button>
    </form>
</div>

<!-- SALES OVERVIEW -->
<div class="panel">
    <h2>Sales Overview</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <span>Total Orders</span>
            <strong><?= (int) $sales['total_orders'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Products Sold</span>
            <strong><?= $productsSold ?></strong>
        </div>

        <div class="stat-card">
            <span>Total Revenue</span>
            <strong><?= money($sales['total_revenue']) ?></strong>
        </div>

        <div class="stat-card">
            <span>New Customers</span>
            <strong><?= $newCustomers ?></strong>
        </div>

    </div>
</div>

<!-- INVENTORY OVERVIEW -->
<div class="panel">
    <h2>Current Inventory</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <span>Active Products</span>
            <strong><?= (int) $inventory['total_products'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Total Stock Units</span>
            <strong><?= (int) $inventory['total_stock'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Low Stock</span>
            <strong><?= (int) $inventory['low_stock'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Out of Stock</span>
            <strong><?= (int) $inventory['out_of_stock'] ?></strong>
        </div>

    </div>
</div>

<!-- BEST-SELLING PRODUCTS -->
<div class="panel">
    <h2>Top 5 Best-Selling Products</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity Sold</th>
                    <th>Total Sales</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$bestSelling): ?>

                    <tr>
                        <td colspan="3">No sales recorded this month.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($bestSelling as $product): ?>

                        <tr>
                            <td><?= e($product['product_name']) ?></td>
                            <td><?= (int) $product['quantity_sold'] ?></td>
                            <td><?= money($product['total_sales']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- LOW-STOCK PRODUCTS -->
<div class="panel">
    <h2>Low-Stock Products</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Available Stock</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$lowStockProducts): ?>

                    <tr>
                        <td colspan="2">All products have sufficient stock.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($lowStockProducts as $product): ?>

                        <tr>
                            <td><?= e($product['name']) ?></td>
                            <td><?= (int) $product['stock'] ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
