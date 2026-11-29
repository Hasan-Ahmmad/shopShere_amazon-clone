<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

// HANDLE CATEGORY ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    // ADD CATEGORY
    if ($action === 'add') {

        $categoryName = trim($_POST['name'] ?? '');

        if ($categoryName !== '') {

            try {

                $insert = $pdo->prepare(
                    'INSERT INTO categories (name) VALUES (?)'
                );

                $insert->execute([$categoryName]);

                set_flash('Category added.');

            } catch (PDOException $error) {

                set_flash('That category already exists.', 'warning');

            }
        }
    }

    // DELETE CATEGORY
    if ($action === 'delete') {

        $categoryId = (int) ($_POST['id'] ?? 0);

        // REMOVE CATEGORY LINKS FROM PRODUCTS
        $updateProducts = $pdo->prepare(
            'UPDATE products
             SET category_id = NULL
             WHERE category_id = ?'
        );

        $updateProducts->execute([$categoryId]);

        // DELETE CATEGORY
        $deleteCategory = $pdo->prepare(
            'DELETE FROM categories WHERE id = ?'
        );

        $deleteCategory->execute([$categoryId]);

        set_flash('Category deleted.');
    }

    redirect('admin/categories.php');
}

// GET ALL CATEGORIES AND PRODUCT COUNTS
$categories = $pdo->query(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Categories';

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">STORE ORGANIZATION</p>
        <h1>Categories</h1>
    </div>
</div>

<?php require __DIR__ . '/nav.php'; ?>

<!-- ADD CATEGORY FORM -->
<form method="post" class="inline-form panel">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrf_token()) ?>"
    >

    <input
        type="hidden"
        name="action"
        value="add"
    >

    <input
        name="name"
        placeholder="New category name"
        required
    >

    <button class="btn btn-primary">
        Add category
    </button>

</form>

<!-- CATEGORY TABLE -->
<div class="table-wrap">

    <table>

        <thead>
            <tr>
                <th>Category</th>
                <th>Products</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($categories as $category): ?>

                <tr>

                    <td>
                        <?= e($category['name']) ?>
                    </td>

                    <td>
                        <?= (int) $category['product_count'] ?>
                    </td>

                    <td>

                        <form
                            method="post"
                            onsubmit="return confirm('Delete this category? Products will become uncategorized.')"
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
                                value="<?= (int) $category['id'] ?>"
                            >

                            <button class="link-button danger-text">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>