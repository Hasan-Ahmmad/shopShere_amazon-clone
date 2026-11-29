<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';


// All responses from this file will be JSON.
header('Content-Type: application/json; charset=utf-8');


// Check whether the customer is logged in.

if (!is_logged_in()) {

    http_response_code(401);

    echo json_encode([
        'ok' => false,
        'message' => 'Please sign in before adding items to your cart.'
    ]);

    exit;
}


//  Validate the POST request and CSRF token.

$validRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['csrf_token'])
    && is_string($_POST['csrf_token'])
    && hash_equals(csrf_token(), $_POST['csrf_token']);

if (!$validRequest) {

    http_response_code(419);

    echo json_encode([
        'ok' => false,
        'message' => 'Session expired. Refresh the page and try again.'
    ]);

    exit;
}


//  Get product ID and requested quantity.

$productId = (int) ($_POST['product_id'] ?? 0);

$quantity = max(1, (int) ($_POST['quantity'] ?? 1));


// 4 Check whether the product exists and is active.

$stmt = $pdo->prepare(
    'SELECT id, stock, is_active
     FROM products
     WHERE id = ?'
);

$stmt->execute([$productId]);

$product = $stmt->fetch();


if (!$product || !(int) $product['is_active']) {

    http_response_code(404);

    echo json_encode([
        'ok' => false,
        'message' => 'Product not found.'
    ]);

    exit;
}

//  Check available stock.

if ($quantity > (int) $product['stock']) {

    http_response_code(422);

    echo json_encode([
        'ok' => false,
        'message' => 'Requested quantity is not available.'
    ]);

    exit;
}


//  Check whether this product is already in the cart.

$check = $pdo->prepare(
    'SELECT id, quantity
     FROM cart_items
     WHERE user_id = ? AND product_id = ?'
);

$check->execute([
    current_user()['id'],
    $productId
]);

$existingItem = $check->fetch();


//  Calculate the new cart quantity.

$currentQuantity = (int) ($existingItem['quantity'] ?? 0);

$newQuantity = $currentQuantity + $quantity;


// Check whether the new quantity exceeds available stock.

if ($newQuantity > (int) $product['stock']) {

    http_response_code(422);

    echo json_encode([
        'ok' => false,
        'message' => 'Your cart quantity would exceed available stock.'
    ]);

    exit;
}


//  Update existing cart item or insert a new one.

if ($existingItem) {

    // Product already exists in the cart.
    $update = $pdo->prepare(
        'UPDATE cart_items
         SET quantity = ?
         WHERE id = ?'
    );

    $update->execute([
        $newQuantity,
        $existingItem['id']
    ]);

} else {

    // Product is not yet in the cart.
    $insert = $pdo->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity)
         VALUES (?, ?, ?)'
    );

    $insert->execute([
        current_user()['id'],
        $productId,
        $quantity
    ]);
}


//  Send the response back to JavaScript.

echo json_encode([
    'ok' => true,
    'message' => 'Added to cart.',
    'cartCount' => cart_count($pdo)
]);
