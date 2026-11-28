<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf();

$action = $_POST['action'] ?? '';
$itemId = (int) ($_POST['item_id'] ?? 0);
$userId = (int) current_user()['id'];

// Make sure the selected cart item belongs to the signed-in customer.
$findItem = $pdo->prepare(
    'SELECT ci.id, ci.product_id, p.stock
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.id = ? AND ci.user_id = ?'
);
$findItem->execute([$itemId, $userId]);
$item = $findItem->fetch();

if (!$item) {
    set_flash('Cart item not found.', 'danger');
    redirect('cart.php');
}

if ($action === 'remove') {
    $delete = $pdo->prepare(
        'DELETE FROM cart_items WHERE id = ? AND user_id = ?'
    );
    $delete->execute([$itemId, $userId]);

    set_flash('Item removed from cart.');
} elseif ($action === 'update') {
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if ($quantity < 1 || $quantity > (int) $item['stock']) {
        set_flash('Choose a quantity within the available stock.', 'warning');
    } else {
        $update = $pdo->prepare(
            'UPDATE cart_items
             SET quantity = ?
             WHERE id = ? AND user_id = ?'
        );
        $update->execute([$quantity, $itemId, $userId]);

        set_flash('Cart updated.');
    }
}

redirect('cart.php');
