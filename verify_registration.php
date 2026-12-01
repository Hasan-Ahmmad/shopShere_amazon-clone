
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

// CHECK PENDING REGISTRATION
if (!isset($_SESSION['pending_registration_user_id'])) {
    redirect('register.php');
}

$pageTitle = 'Verify Registration';
$error = '';

$userId = (int) $_SESSION['pending_registration_user_id'];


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


        if (!$otpRecord) {

            $error = 'Verification code not found. Please register again.';

        } elseif (strtotime($otpRecord['expires_at']) < time()) {

            // DELETE EXPIRED REGISTRATION
            $stmt = $pdo->prepare(
                'DELETE FROM users
                 WHERE id = ? AND is_active = 0'
            );

            $stmt->execute([$userId]);

            unset($_SESSION['pending_registration_user_id']);

            set_flash('Your verification code expired. Please register again.');

            redirect('register.php');

        } elseif ((int) $otpRecord['attempts'] >= 5) {

            // REMOVE UNVERIFIED ACCOUNT AFTER TOO MANY ATTEMPTS
            $stmt = $pdo->prepare(
                'DELETE FROM users
                 WHERE id = ? AND is_active = 0'
            );

            $stmt->execute([$userId]);

            unset($_SESSION['pending_registration_user_id']);

            set_flash('Too many incorrect attempts. Please register again.');

            redirect('register.php');

        } elseif (password_verify($otp, $otpRecord['otp_hash'])) {

            // ACTIVATE THE USER ACCOUNT
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET is_active = 1
                 WHERE id = ? AND is_active = 0'
            );

            $stmt->execute([$userId]);


            // DELETE USED OTP
            $stmt = $pdo->prepare(
                'DELETE FROM login_otps WHERE user_id = ?'
            );

            $stmt->execute([$userId]);

            // CLEAR PENDING REGISTRATION
            unset($_SESSION['pending_registration_user_id']);

            // SHOW SUCCESS MESSAGE
            set_flash('Email verified! Your account has been created. Please sign in.');

            redirect('login.php');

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
        Enter the code below to activate your ShopSphere account.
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
            Verify Email
        </button>

    </form>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
