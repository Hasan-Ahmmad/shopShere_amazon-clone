<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Products';

// Read the search and filter values from the URL.
$searchText = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$minimumPrice = ($_GET['min'] ?? '') !== '' ? max(0, (float) $_GET['min']) : null;
$maximumPrice = ($_GET['max'] ?? '') !== '' ? max(0, (float) $_GET['max']) : null;

// Only allow these sort options. This keeps the ORDER BY value safe.
$sortOptions = [
    'newest' => 'p.created_at DESC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name' => 'p.name ASC'
];

$selectedSort = $_GET['sort'] ?? 'newest';
$orderBy = $sortOptions[$selectedSort] ?? $sortOptions['newest'];

// Start with all active products. Add filters only when the customer uses them.
$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1';

$queryParameters = [];

if ($searchText !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $queryParameters[] = '%' . $searchText . '%';
    $queryParameters[] = '%' . $searchText . '%';
}

if ($categoryId) {
    $sql .= ' AND p.category_id = ?';
    $queryParameters[] = $categoryId;
}

if ($minimumPrice !== null) {
    $sql .= ' AND p.price >= ?';
    $queryParameters[] = $minimumPrice;
}

if ($maximumPrice !== null) {
    $sql .= ' AND p.price <= ?';
    $queryParameters[] = $maximumPrice;
}

$sql .= ' ORDER BY ' . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($queryParameters);
$products = $stmt->fetchAll();
$categories = get_categories($pdo);

require __DIR__ . '/includes/header.php';
?>

<div class="page-title-row">
    <div>
        <p class="eyebrow">THE SHOP</p>
        <h1>All products</h1>
        <p class="muted"><?= count($products) ?> product(s) found</p>
    </div>
</div>

<form class="filter-panel" method="get">
    <input
        type="search"
        name="q"
        placeholder="Search products"
        value="<?= e($searchText) ?>"
    >

    <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $category): ?>
            <option
                value="<?= (int) $category['id'] ?>"
                <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
            >
                <?= e($category['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <input
        type="number"
        min="0"
        step="0.01"
        name="min"
        placeholder="Min price"
        value="<?= e($_GET['min'] ?? '') ?>"
    >

    <input
        type="number"
        min="0"
        step="0.01"
        name="max"
        placeholder="Max price"
        value="<?= e($_GET['max'] ?? '') ?>"
    >

    <select name="sort">
        <option value="newest" <?= $selectedSort === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $selectedSort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_desc" <?= $selectedSort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        <option value="name" <?= $selectedSort === 'name' ? 'selected' : '' ?>>Name</option>
    </select>

    <button class="btn btn-primary">Apply</button>
    <a class="btn btn-outline" href="<?= e(url('products.php')) ?>">Clear</a>
</form>

<?php if ($products): ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php require __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <h3>No matching products</h3>
        <p>Try another search or clear your filters.</p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
