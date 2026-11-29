<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

// If the user is already logged in, go to the homepage.
if (is_logged_in()) {
    redirect('');
}

$pageTitle = 'Sign in';
$error = '';


// Handle the login form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // Get email and password from the submitted form.
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';


    // Find an active user with this email.
    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, role
         FROM users
         WHERE email = ? AND is_active = 1'
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();


    // Verify the password.
    if ($user && password_verify($password, $user['password_hash'])) {

        // Create a new session ID after successful login.
        session_regenerate_id(true);

        // Do not keep the password hash in the session.
        unset($user['password_hash']);

        // Store user information in the session.
        $_SESSION['user'] = $user;

        // Show a welcome message on the next page.
        set_flash('Welcome back, ' . $user['name'] . '!');

        // Redirect based on the user's role.
        redirect(
            $user['role'] === 'admin'
                ? 'admin/index.php'
                : ''
        );

    } else {

        // Show an error if email or password is incorrect.
        $error = 'Incorrect email or password.';
    }
}


// Load the common header.
require __DIR__ . '/includes/header.php';

?>

<div class="auth-card">

    <p class="eyebrow">WELCOME BACK</p>

    <h1>Sign in</h1>


    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <form method="post" class="form-stack">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <label>
            Email
            <input type="email" name="email" required>
        </label>

        <label>
            Password
            <input type="password" name="password" required>
        </label>

        <button class="btn btn-primary btn-block">
            Sign in
        </button>

    </form>


    <p class="form-note">
        New to ShopSphere?
        <a href="<?= e(url('register.php')) ?>">
            Create an account
        </a>
    </p>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
