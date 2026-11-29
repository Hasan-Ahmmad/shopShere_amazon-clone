<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

// GET PRODUCT ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

// SET DEFAULT PRODUCT VALUES
$product = [
    'name' => '',
    'description' => '',
    'price' => '',
    'stock' => '',
    'category_id' => '',
    'image' => '',
    'is_active' => 1
];

// GET EXISTING PRODUCT
if ($id) {

    $stmt = $pdo->prepare(
        'SELECT * FROM products WHERE id = ?'
    );

    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        set_flash('Product not found.', 'danger');
        redirect('admin/products.php');
    }

    $product = $found;
}

$errors = [];

// HANDLE FORM SUBMISSION

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // GET FORM VALUES

    $product['name'] = trim($_POST['name'] ?? '');
    $product['description'] = trim($_POST['description'] ?? '');
    $product['price'] = $_POST['price'] ?? '';
    $product['stock'] = $_POST['stock'] ?? '';
    $product['category_id'] = $_POST['category_id'] ?? '';
    $product['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    // VALIDATE PRODUCT NAME

    if ($product['name'] === '') {
        $errors[] = 'Product name is required.';
    }

    // VALIDATE PRICE

    if (!is_numeric($product['price']) || (float) $product['price'] < 0) {
        $errors[] = 'Enter a valid price.';
    }

    // VALIDATE STOCK

    if (
        filter_var($product['stock'], FILTER_VALIDATE_INT) === false
        || (int) $product['stock'] < 0
    ) {
        $errors[] = 'Enter a valid stock quantity.';
    }

    // VALIDATE PRODUCT IMAGE
    
    $imageName = $product['image'];

    if (!empty($_FILES['image']['name'])) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Image upload failed.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {

                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';

            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {

                $errors[] = 'Image must be 2 MB or smaller.';

            } else {

                $imageName = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];

            }
        }
    }

    // SAVE PRODUCT IF THERE ARE NO ERRORS

    if (!$errors) {

        // MOVE UPLOADED IMAGE

        if (!empty($_FILES['image']['name'])) {

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                __DIR__ . '/../uploads/' . $imageName
            );

        }

        $categoryId = (int) $product['category_id'] ?: null;

        // UPDATE EXISTING PRODUCT
        if ($id) {

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET category_id = ?,
                     name = ?,
                     description = ?,
                     price = ?,
                     stock = ?,
                     image = ?,
                     is_active = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $categoryId,
                $product['name'],
                $product['description'],
                $product['price'],
                $product['stock'],
                $imageName,
                $product['is_active'],
                $id
            ]);

        } else {

            // INSERT NEW PRODUCT
            $stmt = $pdo->prepare(
                'INSERT INTO products
                 (category_id, name, description, price, stock, image, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $categoryId,
                $product['name'],
                $product['description'],
                $product['price'],
                $product['stock'],
                $imageName,
                $product['is_active']
            ]);

        }

        set_flash('Product saved successfully.');
        redirect('admin/products.php');
    }
}

// GET CATEGORIES
$categories = get_categories($pdo);

$pageTitle = $id ? 'Edit product' : 'Add product';

require __DIR__ . '/../includes/header.php';

?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">STORE CATALOG</p>
        <h1><?= $id ? 'Edit product' : 'Add product' ?></h1>
    </div>
</div>

<?php require __DIR__ . '/nav.php'; ?>

<?php if ($errors): ?>

    <div class="alert alert-danger">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php endif; ?>

<form
    method="post"
    enctype="multipart/form-data"
    class="panel form-stack"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrf_token()) ?>"
    >

    <label>
        Product name

        <input
            name="name"
            required
            value="<?= e($product['name']) ?>"
        >
    </label>

    <label>
        Description

        <textarea name="description" rows="5"><?= e($product['description']) ?></textarea>
    </label>

    <div class="form-grid">

        <label>
            Price (BDT)

            <input
                type="number"
                name="price"
                min="0"
                step="0.01"
                required
                value="<?= e((string) $product['price']) ?>"
            >
        </label>

        <label>
            Stock

            <input
                type="number"
                name="stock"
                min="0"
                required
                value="<?= e((string) $product['stock']) ?>"
            >
        </label>

    </div>

    <label>
        Category

        <select name="category_id">

            <option value="">Uncategorized</option>

            <?php foreach ($categories as $c): ?>

                <option
                    value="<?= (int) $c['id'] ?>"
                    <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>
                >
                    <?= e($c['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>
    </label>

    <label>
        Product image (JPG, PNG, WEBP; max 2 MB)

        <input
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp"
        >
    </label>

    <label class="checkbox-label">

        <input
            type="checkbox"
            name="is_active"
            value="1"
            <?= $product['is_active'] ? 'checked' : '' ?>
        >

        Active and visible in store

    </label>

    <button class="btn btn-primary">
        Save product
    </button>

    <a href="<?= e(url('admin/products.php')) ?>">
        Cancel
    </a>

</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>