
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/mail.php';

// REDIRECT ALREADY LOGGED-IN USERS
if (is_logged_in()) {
    redirect('');
}

$pageTitle = 'Sign in';
$error = '';


// HANDLE LOGIN FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // FIND ACTIVE USER
    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, role
         FROM users
         WHERE email = ? AND is_active = 1'
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();


    // CHECK PASSWORD
    if ($user && password_verify($password, $user['password_hash'])) {

        // GENERATE SIX-DIGIT OTP
        $otp = (string) random_int(100000, 999999);

        // HASH OTP
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        // SET OTP EXPIRATION TIME
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        // SAVE OTP IN DATABASE
        $stmt = $pdo->prepare(
            'INSERT INTO login_otps
                (user_id, otp_hash, expires_at, attempts)
             VALUES (?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE
                otp_hash = VALUES(otp_hash),
                expires_at = VALUES(expires_at),
                attempts = 0,
                created_at = CURRENT_TIMESTAMP'
        );

        $stmt->execute([
            $user['id'],
            $otpHash,
            $expiresAt
        ]);

        // SEND OTP EMAIL
        if (sendOtpEmail($email, $otp)) {

            // STORE PENDING USER ID
            $_SESSION['pending_otp_user_id'] = $user['id'];

            // REDIRECT TO OTP PAGE
            redirect('verify_otp.php');

        } else {

            // REMOVE OTP IF EMAIL SENDING FAILS
            $stmt = $pdo->prepare(
                'DELETE FROM login_otps WHERE user_id = ?'
            );

            $stmt->execute([$user['id']]);

            $error = 'Unable to send verification email. Please try again.';
        }

    } else {

        $error = 'Incorrect email or password.';
    }
}


// LOAD HEADER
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
            <input
                type="email"
                name="email"
                required
            >
        </label>

        <label>
            Password

        <div class="password-wrapper">
            <input
                type="password"
                name="password"
                id="login-password"
                required
            >

            <button
                type="button"
                class="toggle-password"
                data-target="login-password"
            >
                Show
            </button>

            </div>
            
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
