
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/mail.php';

// CHECK WHETHER THE USER IS ALREADY LOGGED IN
if (is_logged_in()) {
    redirect('');
}

// INITIALIZE PAGE VARIABLES
$pageTitle = 'Create account';

$errors = [];

$name = '';
$email = '';
$phone = '';
$address = '';


// HANDLE REGISTRATION FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // GET FORM VALUES
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    // VALIDATE FORM VALUES
    if ($name === '') {
        $errors[] = 'Name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }


    // CHECK WHETHER THE EMAIL ALREADY EXISTS
    if (!$errors) {

        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = ?'
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }


    // CREATE AN INACTIVE ACCOUNT
    if (!$errors) {

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = '
            INSERT INTO users
            (name, email, phone, address, password_hash, is_active)
            VALUES (?, ?, ?, ?, ?, 0)
        ';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $name,
            $email,
            $phone,
            $address,
            $passwordHash
        ]);

        // GET THE NEW USER ID
        $userId = (int) $pdo->lastInsertId();


        // GENERATE A SIX-DIGIT OTP
        $otp = (string) random_int(100000, 999999);

        // HASH THE OTP
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        // SET OTP EXPIRATION TIME
        $expiresAt = date('Y-m-d H:i:s', time() + 300);


        // SAVE OTP IN DATABASE
        $stmt = $pdo->prepare(
            'INSERT INTO login_otps
                (user_id, otp_hash, expires_at, attempts)
             VALUES (?, ?, ?, 0)'
        );

        $stmt->execute([
            $userId,
            $otpHash,
            $expiresAt
        ]);


        // SEND VERIFICATION EMAIL
        if (sendOtpEmail($email, $otp)) {

            // STORE PENDING REGISTRATION
            $_SESSION['pending_registration_user_id'] = $userId;

            // REDIRECT TO REGISTRATION VERIFICATION
            redirect('verify_registration.php');

        } else {

            // DELETE INACTIVE ACCOUNT IF EMAIL SENDING FAILS
            $stmt = $pdo->prepare(
                'DELETE FROM users
                 WHERE id = ? AND is_active = 0'
            );

            $stmt->execute([$userId]);

            $errors[] = 'Unable to send verification email. Please try again.';
        }
    }
}


// LOAD HEADER
require __DIR__ . '/includes/header.php';

?>

<div class="auth-card">

    <p class="eyebrow">JOIN SHOPSPHERE</p>

    <h1>Create your account</h1>

    <?php if ($errors): ?>

        <div class="alert alert-danger">

            <ul>
                <?php foreach ($errors as $error): ?>

                    <li><?= e($error) ?></li>

                <?php endforeach; ?>
            </ul>

        </div>

    <?php endif; ?>


    <form method="post" class="form-stack">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <label>
            Full name
            <input
                name="name"
                required
                value="<?= e($name) ?>"
            >
        </label>

        <label>
            Email
            <input
                type="email"
                name="email"
                required
                value="<?= e($email) ?>"
            >
        </label>

        <label>
            Phone
            <input
                name="phone"
                value="<?= e($phone) ?>"
            >
        </label>

        <label>
            Address
            <textarea name="address" rows="2"><?= e($address) ?></textarea>
        </label>

        <label>
            Password

        <div class="password-wrapper">
        <input
            type="password"
            name="password"
            id="register-password"
            minlength="8"
            required
        >

        <button
            type="button"
            class="toggle-password"
            data-target="register-password"
        >
            Show
        </button>

        </div>

        </label>

        <label>
             Confirm password

        <div class="password-wrapper">
        <input
            type="password"
            name="confirm_password"
            id="confirm-password"
            minlength="8"
            required
        >

        <button
            type="button"
            class="toggle-password"
            data-target="confirm-password"
        >
            Show
        </button> 

        </div>
        
        </label>

        <button class="btn btn-primary btn-block">
            Create account
        </button>

    </form>

    <p class="form-note">
        Already registered?
        <a href="<?= e(url('login.php')) ?>">
            Sign in
        </a>
    </p>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
