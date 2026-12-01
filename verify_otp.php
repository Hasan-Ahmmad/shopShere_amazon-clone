
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

// CHECK PENDING LOGIN
if (!isset($_SESSION['pending_otp_user_id'])) {
    redirect('login.php');
}

$pageTitle = 'Verify Email';
$error = '';

$userId = (int) $_SESSION['pending_otp_user_id'];


// HANDLE OTP SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $otp = trim($_POST['otp'] ?? '');

    // CHECK OTP FORMAT
    if (!preg_match('/^\d{6}$/', $otp)) {

        $error = 'Please enter a valid six-digit code.';

    } else {

        // FIND OTP RECORD
        $stmt = $pdo->prepare(
            'SELECT otp_hash, expires_at, attempts
             FROM login_otps
             WHERE user_id = ?'
        );

        $stmt->execute([$userId]);

        $otpRecord = $stmt->fetch();


        // CHECK OTP RECORD
        if (!$otpRecord) {

            $error = 'Verification code not found. Please sign in again.';

        } elseif (strtotime($otpRecord['expires_at']) < time()) {

            // CHECK EXPIRATION
            $stmt = $pdo->prepare(
                'DELETE FROM login_otps WHERE user_id = ?'
            );

            $stmt->execute([$userId]);

            $error = 'Verification code expired. Please sign in again.';

        } elseif ((int) $otpRecord['attempts'] >= 5) {

            $error = 'Too many incorrect attempts. Please sign in again.';

        } elseif (password_verify($otp, $otpRecord['otp_hash'])) {

            // FIND USER
            $stmt = $pdo->prepare(
                'SELECT id, name, email, role
                 FROM users
                 WHERE id = ? AND is_active = 1'
            );

            $stmt->execute([$userId]);

            $user = $stmt->fetch();


            if ($user) {

                // DELETE USED OTP
                $stmt = $pdo->prepare(
                    'DELETE FROM login_otps WHERE user_id = ?'
                );

                $stmt->execute([$userId]);

                // CLEAR PENDING LOGIN
                unset($_SESSION['pending_otp_user_id']);

                // CREATE NEW SESSION ID
                session_regenerate_id(true);

                // COMPLETE LOGIN
                $_SESSION['user'] = $user;

                set_flash('Welcome back, ' . $user['name'] . '!');

                // REDIRECT BASED ON ROLE
                redirect(
                    $user['role'] === 'admin'
                        ? 'admin/index.php'
                        : ''
                );

            } else {

                $error = 'Your account is unavailable.';
            }

        } else {

            // INCREASE FAILED ATTEMPTS
            $stmt = $pdo->prepare(
                'UPDATE login_otps
                 SET attempts = attempts + 1
                 WHERE user_id = ?'
            );

            $stmt->execute([$userId]);

            $error = 'Incorrect verification code.';
        }
    }
}


// LOAD HEADER
require __DIR__ . '/includes/header.php';

?>

<div class="auth-card">

    <p class="eyebrow">EMAIL VERIFICATION</p>

    <h1>Verify your email</h1>

    <p>
        We sent a six-digit verification code to your email.
        Enter the code below to complete your login.
    </p>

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
            Verification Code

            <input
                type="text"
                name="otp"
                inputmode="numeric"
                maxlength="6"
                pattern="[0-9]{6}"
                placeholder="Enter 6-digit code"
                required
            >
        </label>

        <button class="btn btn-primary btn-block">
            Verify and Sign in
        </button>

    </form>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
