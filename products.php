<?php

// 1. Load configuration and helper functions.
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Products';


// 2. Read search and filter values from the URL.

$searchText = trim($_GET['q'] ?? '');

$categoryId = filter_input(
    INPUT_GET,
    'category',
    FILTER_VALIDATE_INT
) ?: 0;

$minimumPrice = ($_GET['min'] ?? '') !== ''
    ? max(0, (float) $_GET['min'])
    : null;

$maximumPrice = ($_GET['max'] ?? '') !== ''
    ? max(0, (float) $_GET['max'])
    : null;


// 3. Define the allowed sorting options.

$sortOptions = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC'
];

$selectedSort = $_GET['sort'] ?? 'newest';

$orderBy = $sortOptions[$selectedSort]
    ?? $sortOptions['newest'];


// 4. Start building the SQL query.

$sql = '
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
';

$queryParameters = [];


// 5. Add the search condition if the user entered something.

if ($searchText !== '') {

    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';

    $queryParameters[] = '%' . $searchText . '%';
    $queryParameters[] = '%' . $searchText . '%';
}


// 6. Add the category condition if a category was selected.

if ($categoryId) {

    $sql .= ' AND p.category_id = ?';

    $queryParameters[] = $categoryId;
}


// 7. Add the minimum price condition.

if ($minimumPrice !== null) {

    $sql .= ' AND p.price >= ?';

    $queryParameters[] = $minimumPrice;
}


// 8. Add the maximum price condition.

if ($maximumPrice !== null) {

    $sql .= ' AND p.price <= ?';

    $queryParameters[] = $maximumPrice;
}


// 9. Add the selected sorting option.

$sql .= ' ORDER BY ' . $orderBy;


// 10. Execute the SQL query.

$stmt = $pdo->prepare($sql);

$stmt->execute($queryParameters);

$products = $stmt->fetchAll();


// 11. Get categories for the filter dropdown.

$categories = get_categories($pdo);


// 12. Load the common header.

require __DIR__ . '/includes/header.php';

?>


<!-- 13. Page heading -->

<div class="page-title-row">

    <div>
        <p class="eyebrow">THE SHOP</p>

        <h1>All products</h1>

        <p class="muted">
            <?= count($products) ?> product(s) found
        </p>
    </div>

</div>


<!-- 14. Search and filter form -->

<form class="filter-panel" method="get">

    <!-- Search -->
    <input
        type="search"
        name="q"
        placeholder="Search products"
        value="<?= e($searchText) ?>"
    >


    <!-- Category filter -->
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


    <!-- Minimum price -->
    <input
        type="number"
        min="0"
        step="0.01"
        name="min"
        placeholder="Min price"
        value="<?= e($_GET['min'] ?? '') ?>"
    >


    <!-- Maximum price -->
    <input
        type="number"
        min="0"
        step="0.01"
        name="max"
        placeholder="Max price"
        value="<?= e($_GET['max'] ?? '') ?>"
    >


    <!-- Sorting -->
    <select name="sort">

        <option value="newest" <?= $selectedSort === 'newest' ? 'selected' : '' ?>>
            Newest
        </option>

        <option value="price_asc" <?= $selectedSort === 'price_asc' ? 'selected' : '' ?>>
            Price: low to high
        </option>

        <option value="price_desc" <?= $selectedSort === 'price_desc' ? 'selected' : '' ?>>
            Price: high to low
        </option>

        <option value="name" <?= $selectedSort === 'name' ? 'selected' : '' ?>>
            Name
        </option>

    </select>


    <!-- Form buttons -->
    <button class="btn btn-primary">
        Apply
    </button>

    <a class="btn btn-outline" href="<?= e(url('products.php')) ?>">
        Clear
    </a>

</form>


<!-- 15. Display matching products -->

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


<!-- 16. Load the common footer -->

<?php require __DIR__ . '/includes/footer.php'; ?>
