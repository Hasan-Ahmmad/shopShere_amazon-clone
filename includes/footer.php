</main>

<footer class="ss-site-footer">

    <div class="container ss-footer-main">

        <div class="ss-footer-brand">
            <a class="ss-brand ss-footer-logo" href="<?= e(url()) ?>">
                Shop<span>Sphere</span>
            </a>

            <p>
                A simple place to discover everyday products
                and enjoy a convenient shopping experience.
            </p>
        </div>

        <div class="ss-footer-column">
            <h3>Explore</h3>
            <a href="<?= e(url('products.php')) ?>">All products</a>
            <a href="<?= e(url('cart.php')) ?>">Shopping cart</a>
        </div>

        <div class="ss-footer-column">
            <h3>Your account</h3>

            <?php if (is_logged_in()): ?>
                <a href="<?= e(url('orders.php')) ?>">My orders</a>
                <a href="<?= e(url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Sign in</a>
                <a href="<?= e(url('register.php')) ?>">Create account</a>
            <?php endif; ?>
        </div>

    </div>

    <div class="ss-footer-bottom">
        <div class="container">
            <span>© <?= date('Y') ?> ShopSphere. All rights reserved.</span>
            <span>Designed for a simpler shopping experience.</span>
        </div>
    </div>

</footer>

</body>
</html>
