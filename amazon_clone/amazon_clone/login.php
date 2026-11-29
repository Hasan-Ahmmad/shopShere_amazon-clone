<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('');
$pageTitle = 'Sign in';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=? AND is_active=1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        set_flash('Welcome back, '.$user['name'].'!');
        redirect($user['role'] === 'admin' ? 'admin/index.php' : '');
    } else {
        $error = 'Incorrect email or password.';
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card"><p class="eyebrow">WELCOME BACK</p><h1>Sign in</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn btn-primary btn-block">Sign in</button>
</form><p class="form-note">New to ShopSphere? <a href="<?= e(url('register.php')) ?>">Create an account</a></p></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
