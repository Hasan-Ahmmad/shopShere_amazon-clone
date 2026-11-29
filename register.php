<?php

// 1. Load configuration and helper functions.

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';


// 2. Check whether the user is already logged in.

if (is_logged_in()) {
    redirect('');
}


// 3. Initialize page variables.

$pageTitle = 'Create account';

$errors = [];

$name = '';
$email = '';
$phone = '';
$address = '';


// 4. Process the form when it is submitted.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify the CSRF token.
    verify_csrf();


    // 5. Collect submitted form values.

    $name = trim($_POST['name'] ?? '');

    $email = strtolower(trim($_POST['email'] ?? ''));

    $phone = trim($_POST['phone'] ?? '');

    $address = trim($_POST['address'] ?? '');

    $password = $_POST['password'] ?? '';

    $confirmPassword = $_POST['confirm_password'] ?? '';


    // 6. Validate the submitted information.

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


    // 7. Check whether the email already exists.

    if (!$errors) {

        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = ?'
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }

    }


    // 8. Insert the new user if there are no errors.

    if (!$errors) {

        $sql = '
            INSERT INTO users
            (name, email, phone, address, password_hash)
            VALUES (?, ?, ?, ?, ?)
        ';

        $stmt = $pdo->prepare($sql);


        // Hash the password before saving it.

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );


        // Execute the INSERT query.

        $stmt->execute([
            $name,
            $email,
            $phone,
            $address,
            $passwordHash
        ]);


        // 9. Show a success message and redirect.

        set_flash('Account created. You can now log in.');

        redirect('login.php');

    }

}


// 10. Load the common header.

require __DIR__ . '/includes/header.php';

?>


<!-- 11. Registration form -->

<div class="auth-card">

    <p class="eyebrow">JOIN SHOPSPHERE</p>

    <h1>Create your account</h1>


    <!-- Display validation errors -->

    <?php if ($errors): ?>

        <div class="alert alert-danger">

            <ul>

                <?php foreach ($errors as $error): ?>

                    <li><?= e($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>


    <!-- Registration form -->

    <form method="post" class="form-stack">


        <!-- CSRF token -->

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >


        <!-- Name -->

        <label>
            Full name

            <input
                name="name"
                required
                value="<?= e($name) ?>"
            >
        </label>


        <!-- Email -->

        <label>
            Email

            <input
                type="email"
                name="email"
                required
                value="<?= e($email) ?>"
            >
        </label>


        <!-- Phone -->

        <label>
            Phone

            <input
                name="phone"
                value="<?= e($phone) ?>"
            >
        </label>


        <!-- Address -->

        <label>
            Address

            <textarea name="address" rows="2"><?= e($address) ?></textarea>
        </label>


        <!-- Password -->

        <label>
            Password

            <input
                type="password"
                name="password"
                minlength="8"
                required
            >
        </label>


        <!-- Confirm password -->

        <label>
            Confirm password

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >
        </label>


        <!-- Submit button -->

        <button class="btn btn-primary btn-block">
            Create account
        </button>

    </form>


    <!-- Link to login page -->

    <p class="form-note">
        Already registered?

        <a href="<?= e(url('login.php')) ?>">
            Sign in
        </a>
    </p>

</div>


<!-- 12. Load the common footer -->

<?php require __DIR__ . '/includes/footer.php'; ?>
