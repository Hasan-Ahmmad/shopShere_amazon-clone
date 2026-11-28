<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

$customers = $pdo->query(
    "SELECT u.id, u.name, u.email, u.phone, u.created_at,
            COUNT(o.id) AS order_count
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE u.role = 'customer'
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetchAll();

$pageTitle = 'Customers';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">CUSTOMER DIRECTORY</p>
        <h1>Customers</h1>
    </div>
</div>

<?php require __DIR__ . '/nav.php'; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Orders</th>
                <th>Joined</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?= e($customer['name']) ?></td>
                    <td><?= e($customer['email']) ?></td>
                    <td><?= e($customer['phone']) ?></td>
                    <td><?= (int) $customer['order_count'] ?></td>
                    <td><?= e(date('d M Y', strtotime($customer['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
