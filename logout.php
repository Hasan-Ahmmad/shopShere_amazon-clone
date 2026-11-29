<?php

// Load configuration and helper functions.
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';


// Step 1: Clear all session variables.
$_SESSION = [];


// Step 2: Delete the session cookie from the browser.
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}


// Step 3: Destroy the session on the server.
session_destroy();


// Step 4: Redirect to the homepage.
header('Location: ' . url(''));

exit;
