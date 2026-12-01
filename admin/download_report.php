
<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

// CHECK ADMIN ACCESS
require_admin();

// LOAD DOMPDF
require __DIR__ . '/../dompdf/autoload.inc.php';

// GET THE SELECTED MONTH
$selectedMonth = $_GET['month'] ?? date('Y-m');

if (!is_string($selectedMonth) || !preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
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

$monthName = $startDate->format('F Y');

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
        COALESCE(SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END), 0) AS low_stock,
        COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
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

// GET NEW CUSTOMERS
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM users
     WHERE role = 'customer'
       AND created_at >= ?
       AND created_at < ?"
);

$stmt->execute([$start, $end]);
$newCustomers = (int) $stmt->fetchColumn();

// ESCAPE HTML OUTPUT
function reportEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// CREATE BEST-SELLING PRODUCT ROWS
$bestSellingRows = '';

foreach ($bestSelling as $product) {
    $bestSellingRows .= '
        <tr>
            <td>' . reportEscape($product['product_name']) . '</td>
            <td>' . (int) $product['quantity_sold'] . '</td>
            <td>৳' . number_format((float) $product['total_sales'], 2) . '</td>
        </tr>
    ';
}

if (!$bestSellingRows) {
    $bestSellingRows = '<tr><td colspan="3">No sales recorded this month.</td></tr>';
}

// CREATE LOW-STOCK PRODUCT ROWS
$lowStockRows = '';

foreach ($lowStockProducts as $product) {
    $lowStockRows .= '
        <tr>
            <td>' . reportEscape($product['name']) . '</td>
            <td>' . (int) $product['stock'] . '</td>
        </tr>
    ';
}

if (!$lowStockRows) {
    $lowStockRows = '<tr><td colspan="2">No low-stock products.</td></tr>';
}

// CREATE PDF HTML
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #333;
            font-size: 11px;
        }

        .header {
            background: #226eba;
            color: white;
            padding: 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 25px;
        }

        .header p {
            margin-bottom: 0;
        }

        h2 {
            color: #234567;
            margin-top: 25px;
            font-size: 16px;
        }

        .stats {
            width: 100%;
            border-collapse: collapse;
        }

        .stats td {
            width: 25%;
            border: 1px solid #ddd;
            padding: 12px;
            text-align: center;
        }

        .stat-label {
            color: #666;
            font-size: 10px;
        }

        .stat-value {
            font-size: 16px;
            font-weight: bold;
            margin-top: 7px;
        }

        table.products {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .products th {
            background: #226eba;
            color: white;
        }

        .products th,
        .products td {
            border: 1px solid #ddd;
            padding: 9px;
            text-align: left;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #777;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>ShopSphere</h1>
        <p>MONTHLY BUSINESS REPORT</p>
        <p>Report Period: ' . reportEscape($monthName) . '</p>
    </div>

    <h2>Sales Overview</h2>

    <table class="stats">
        <tr>
            <td>
                <div class="stat-label">Total Orders</div>
                <div class="stat-value">' . (int) $sales['total_orders'] . '</div>
            </td>

            <td>
                <div class="stat-label">Products Sold</div>
                <div class="stat-value">' . $productsSold . '</div>
            </td>

            <td>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">৳' . number_format((float) $sales['total_revenue'], 2) . '</div>
            </td>

            <td>
                <div class="stat-label">New Customers</div>
                <div class="stat-value">' . $newCustomers . '</div>
            </td>
        </tr>
    </table>

    <h2>Current Inventory</h2>

    <table class="stats">
        <tr>
            <td>
                <div class="stat-label">Active Products</div>
                <div class="stat-value">' . (int) $inventory['total_products'] . '</div>
            </td>

            <td>
                <div class="stat-label">Total Stock Units</div>
                <div class="stat-value">' . (int) $inventory['total_stock'] . '</div>
            </td>

            <td>
                <div class="stat-label">Low Stock</div>
                <div class="stat-value">' . (int) $inventory['low_stock'] . '</div>
            </td>

            <td>
                <div class="stat-label">Out of Stock</div>
                <div class="stat-value">' . (int) $inventory['out_of_stock'] . '</div>
            </td>
        </tr>
    </table>

    <h2>Top 5 Best-Selling Products</h2>

    <table class="products">
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity Sold</th>
                <th>Total Sales</th>
            </tr>
        </thead>

        <tbody>
            ' . $bestSellingRows . '
        </tbody>
    </table>

    <h2>Low-Stock Products</h2>

    <table class="products">
        <thead>
            <tr>
                <th>Product</th>
                <th>Available Stock</th>
            </tr>
        </thead>

        <tbody>
            ' . $lowStockRows . '
        </tbody>
    </table>

    <div class="footer">
        <p>ShopSphere - Monthly Business Report</p>
        <p>Generated electronically.</p>
    </div>

</body>
</html>
';

// GENERATE PDF
$options = new \Dompdf\Options();
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new \Dompdf\Dompdf($options);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// DOWNLOAD PDF
$dompdf->stream(
    'ShopSphere-Monthly-Report-' . $selectedMonth . '.pdf',
    ['Attachment' => true]
);

exit;
