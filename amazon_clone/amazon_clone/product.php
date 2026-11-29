<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_active=1');
$stmt->execute([$id ?: 0]);
$product = $stmt->fetch();
if (!$product) { http_response_code(404); $pageTitle='Product not found'; require __DIR__.'/includes/header.php'; echo '<div class="empty-state"><h2>Product not found</h2><a href="'.e(url('products.php')).'">Back to products</a></div>'; require __DIR__.'/includes/footer.php'; exit; }
$pageTitle = $product['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="detail-layout">
    <div class="detail-image"><?php if ($product['image']): ?><img src="<?= e(url('uploads/'.$product['image'])) ?>" alt="<?= e($product['name']) ?>"><?php else: ?><div class="image-placeholder">No image available</div><?php endif; ?></div>
    <div class="detail-info">
        <p class="eyebrow"><?= e($product['category_name'] ?? 'Product') ?></p>
        <h1><?= e($product['name']) ?></h1>
        <div class="detail-price"><?= money($product['price']) ?></div>
        <p><?= nl2br(e($product['description'])) ?></p>
        <p class="<?= (int)$product['stock'] > 0 ? 'stock-ok' : 'stock-out' ?>"><?= (int)$product['stock'] > 0 ? 'In stock: '.$product['stock'] : 'Currently unavailable' ?></p>
        <?php if ((int)$product['stock'] > 0): ?>
        <div class="buy-row"><label>Quantity <input id="product-quantity" type="number" min="1" max="<?= (int)$product['stock'] ?>" value="1"></label><button class="btn btn-primary add-to-cart" data-product-id="<?= (int)$product['id'] ?>" data-quantity-input="product-quantity">Add to cart</button></div>
        <?php endif; ?>
        <a class="text-link" href="<?= e(url('products.php')) ?>">← Continue shopping</a>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
