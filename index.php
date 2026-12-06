<?php

// LOAD DATABASE CONFIGURATION AND HELPER FUNCTIONS.
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';

// GET THE LATEST 8 ACTIVE PRODUCTS.
$sql = '
    SELECT
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
    ORDER BY p.created_at DESC
    LIMIT 8
';

$featured = $pdo->query($sql)->fetchAll();

// LOAD THE COMMON HEADER.
require __DIR__ . '/includes/header.php';

?>

<!-- HOMEPAGE HERO -->
<section class="ss-hero">

    <div class="ss-hero-content">
        <span class="ss-kicker">WELCOME TO SHOPSPHERE</span>

        <h1>
            Shopping Made
            <span>Simple</span>
        </h1>

        <p>
            Discover everyday essentials, the latest technology,
            fashion and more — all in one place.
        </p>

        <div class="ss-hero-actions">
            <a class="ss-button ss-button-primary" href="<?= e(url('products.php')) ?>">
                Explore products
                <span aria-hidden="true">→</span>
            </a>

            <a class="ss-hero-secondary" href="#featured-products">
                See what's new
            </a>
        </div>

        <div class="ss-hero-note">
            <span class="ss-note-dot"></span>
            A simpler way to shop online
        </div>
    </div>

    <div class="ss-hero-visual" aria-hidden="true">
        <div class="ss-visual-orbit ss-orbit-one"></div>
        <div class="ss-visual-orbit ss-orbit-two"></div>

        <div class="ss-visual-card ss-visual-card-main">
            <div class="ss-visual-icon">✦</div>
            <span>YOUR EVERYDAY FINDS</span>
            <strong>Good things<br>are closer.</strong>
        </div>

        <div class="ss-visual-card ss-visual-card-small">
            <span class="ss-small-icon">✓</span>
            <div>
                <strong>Easy checkout</strong>
                <small>Shop with confidence</small>
            </div>
        </div>
    </div>

</section>


<!-- SHOP BY CATEGORY -->
<section class="ss-section ss-category-section">

    <div class="ss-section-heading">
        <div>
            <span class="ss-kicker">FIND YOUR INTEREST</span>
            <h2>Shop by category</h2>
            <p>Explore the collections available in our store.</p>
        </div>

        <a class="ss-text-link" href="<?= e(url('products.php')) ?>">
            All categories <span aria-hidden="true">→</span>
        </a>
    </div>

    <?php if (!empty($categoriesForNav)): ?>

        <div class="ss-category-grid">

            <?php foreach ($categoriesForNav as $category): ?>

                <a
                    class="ss-category-card"
                    href="<?= e(url('products.php?category=' . (int) $category['id'])) ?>"
                >
                    <span class="ss-category-symbol" aria-hidden="true">✦</span>

                    <span class="ss-category-name">
                        <?= e($category['name']) ?>
                    </span>

                    <span class="ss-category-arrow" aria-hidden="true">↗</span>
                </a>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="ss-empty-state">
            <h3>Categories are coming soon</h3>
            <p>Browse all available products in the meantime.</p>
            <a class="ss-button ss-button-primary" href="<?= e(url('products.php')) ?>">
                Browse products
            </a>
        </div>

    <?php endif; ?>

</section>


<!-- FEATURED PRODUCTS -->
<section class="ss-section ss-featured-section" id="featured-products">

    <div class="ss-section-heading">
        <div>
            <span class="ss-kicker">THE LATEST ADDITIONS</span>
            <h2>Featured products</h2>
            <p>Take a look at what's recently added to ShopSphere.</p>
        </div>

        <a class="ss-text-link" href="<?= e(url('products.php')) ?>">
            View all products <span aria-hidden="true">→</span>
        </a>
    </div>

    <?php if (!empty($featured)): ?>

        <div class="product-grid ss-featured-grid">

            <?php foreach ($featured as $product): ?>

                <?php require __DIR__ . '/includes/product_card.php'; ?>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="ss-empty-state">
            <div class="ss-empty-icon" aria-hidden="true">◇</div>
            <h3>No products available yet</h3>
            <p>New products will appear here when they are added to the store.</p>
        </div>

    <?php endif; ?>

</section>


<!-- SHOPPING EXPERIENCE HIGHLIGHTS -->
<section class="ss-benefit-section">

    <div class="ss-benefit-intro">
        <span class="ss-kicker">A BETTER WAY TO SHOP</span>
        <h2>Everything you need.<br>One simple experience.</h2>
    </div>

    <div class="ss-benefit-list">

        <article class="ss-benefit-item">
            <span class="ss-benefit-number">01</span>
            <div>
                <h3>Explore with ease</h3>
                <p>Find products across different categories in one place.</p>
            </div>
        </article>

        <article class="ss-benefit-item">
            <span class="ss-benefit-number">02</span>
            <div>
                <h3>Checkout simply</h3>
                <p>Place your order using our straightforward checkout process.</p>
            </div>
        </article>

        <article class="ss-benefit-item">
            <span class="ss-benefit-number">03</span>
            <div>
                <h3>Keep track of orders</h3>
                <p>Visit your account to review your order history.</p>
            </div>
        </article>

    </div>

</section>


<!-- FINAL CALL TO ACTION -->
<section class="ss-bottom-cta">
    <div>
        <span class="ss-kicker">READY TO EXPLORE?</span>
        <h2>Your next great find is waiting.</h2>
    </div>

    <a class="ss-button ss-button-light" href="<?= e(url('products.php')) ?>">
        Start shopping <span aria-hidden="true">→</span>
    </a>
</section>


<?php

// LOAD THE COMMON FOOTER.
require __DIR__ . '/includes/footer.php';

?>
