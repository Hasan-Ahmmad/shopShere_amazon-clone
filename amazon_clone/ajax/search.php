<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');

// Do not search until the customer has entered at least two characters.
if (strlen($query) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, name, price
     FROM products
     WHERE is_active = 1 AND name LIKE ?
     ORDER BY name
     LIMIT 8'
);
$stmt->execute(['%' . $query . '%']);

$results = $stmt->fetchAll();
echo json_encode(['results' => $results]);
