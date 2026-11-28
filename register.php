<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('');
$pageTitle = 'Create account';
$errors = [];
$name = $email = $phone = $address = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $check->execute([$email]);
        if ($check->fetch()) $errors[] = 'An account with this email already exists.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (name,email,phone,address,password_hash) VALUES (?,?,?,?,?)');
        $stmt->execute([$name,$email,$phone,$address,password_hash($password,PASSWORD_DEFAULT)]);
        set_flash('Account created. You can now log in.');
        redirect('login.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card"><p class="eyebrow">JOIN SHOPSPHERE</p><h1>Create your account</h1>
<?php if ($errors): ?><div class="alert alert-danger"><ul><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Full name<input name="name" required value="<?= e($name) ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e($email) ?>"></label>
    <label>Phone<input name="phone" value="<?= e($phone) ?>"></label>
    <label>Address<textarea name="address" rows="2"><?= e($address) ?></textarea></label>
    <label>Password<input type="password" name="password" minlength="8" required></label>
    <label>Confirm password<input type="password" name="confirm_password" minlength="8" required></label>
    <button class="btn btn-primary btn-block">Create account</button>
</form><p class="form-note">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
