<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';


// Step 1: Require the user to be logged in.
require_login();


// Step 2: Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    exit('Method not allowed');
}


// Step 3: Verify the CSRF token.
verify_csrf();


// Step 4: Get the requested action and item information.
$action = $_POST['action'] ?? '';

$itemId = (int) ($_POST['item_id'] ?? 0);

$userId = (int) current_user()['id'];


// Step 5: Find the cart item and verify ownership.
$findItem = $pdo->prepare(
    'SELECT ci.id, ci.product_id, p.stock
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.id = ? AND ci.user_id = ?'
);

$findItem->execute([
    $itemId,
    $userId
]);

$item = $findItem->fetch();


// Step 6: Handle a missing or unauthorized cart item.
if (!$item) {

    set_flash('Cart item not found.', 'danger');

    redirect('cart.php');
}


// Step 7: Handle the remove action.
if ($action === 'remove') {

    $delete = $pdo->prepare(
        'DELETE FROM cart_items
         WHERE id = ? AND user_id = ?'
    );

    $delete->execute([
        $itemId,
        $userId
    ]);

    set_flash('Item removed from cart.');

}


// Step 8: Handle the update action.
elseif ($action === 'update') {

    $quantity = (int) ($_POST['quantity'] ?? 1);


    // Validate the requested quantity.
    if (
        $quantity < 1 ||
        $quantity > (int) $item['stock']
    ) {

        set_flash(
            'Choose a quantity within the available stock.',
            'warning'
        );

    } else {

        // Update the cart item quantity.
        $update = $pdo->prepare(
            'UPDATE cart_items
             SET quantity = ?
             WHERE id = ? AND user_id = ?'
        );

        $update->execute([
            $quantity,
            $itemId,
            $userId
        ]);

        set_flash('Cart updated.');
    }
}


// Step 9: Return to the shopping cart page.
redirect('cart.php');
