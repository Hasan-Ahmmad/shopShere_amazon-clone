<article class="product-card">
    <a class="product-image" href="<?= e(url('product.php?id=' . $product['id'])) ?>">
        <?php if (!empty($product['image'])): ?>
            <img src="<?= e(url('uploads/' . $product['image'])) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?>
            <div class="image-placeholder">No image</div>
        <?php endif; ?>
    </a>
    <div class="product-card-body">
        <a class="product-name" href="<?= e(url('product.php?id=' . $product['id'])) ?>"><?= e($product['name']) ?></a>
        <div class="price"><?= money($product['price']) ?></div>
        <div class="muted small"><?= e($product['category_name'] ?? '') ?></div>
        <button class="btn btn-primary add-to-cart" data-product-id="<?= (int)$product['id'] ?>" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>
            <?= (int)$product['stock'] < 1 ? 'Out of stock' : 'Add to cart' ?>
        </button>
    </div>
</article>
