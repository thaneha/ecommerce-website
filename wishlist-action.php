<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Please login to use wishlist.', 'redirect' => BASE_URL . 'login.php']);
}

$userId = current_user_id();
$productId = (int)($_POST['product_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare("DELETE FROM wishlist WHERE id = ?")->execute([$existing['id']]);
    $status = 'removed';
} else {
    $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)")->execute([$userId, $productId]);
    $status = 'added';
}

json_response(['success' => true, 'status' => $status, 'wishlist_count' => get_wishlist_count($pdo, $userId)]);
