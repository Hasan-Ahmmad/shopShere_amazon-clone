<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = 'Manage products';

// HANDLE PRODUCT DEACTIVATION

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {

        $productId = (int) ($_POST['id'] ?? 0);

        // DEACTIVATE THE PRODUCT
        
        $stmt = $pdo->prepare(
            'UPDATE products
             SET is_active = 0
             WHERE id = ?'
        );

        $stmt->execute([$productId]);

        set_flash('Product deactivated.');
    }

    redirect('admin/products.php');
}

// GET ALL PRODUCTS

$products = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC'
)->fetchAll();

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">STORE CATALOG</p>
        <h1>Products</h1>
    </div>

    <a class="btn btn-primary" href="<?= e(url('admin/product_form.php')) ?>">
        + Add product
    </a>
</div>

<?php require __DIR__ . '/nav.php'; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Visibility</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($products as $product): ?>

                <tr>
                    <td>
                        <?= e($product['name']) ?>
                    </td>

                    <td>
                        <?= e($product['category_name'] ?? '—') ?>
                    </td>

                    <td>
                        <?= money($product['price']) ?>
                    </td>

                    <td>
                        <?= (int) $product['stock'] ?>
                    </td>

                    <td>
                        <?= $product['is_active'] ? 'Active' : 'Inactive' ?>
                    </td>

                    <td class="actions">

                        <a href="<?= e(url('admin/product_form.php?id=' . $product['id'])) ?>">
                            Edit
                        </a>

                        <form
                            method="post"
                            onsubmit="return confirm('Deactivate this product?')"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $product['id'] ?>"
                            >

                            <button class="link-button danger-text">
                                Deactivate
                            </button>
                        </form>

                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>