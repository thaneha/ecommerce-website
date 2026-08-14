<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Please login to add items to cart.', 'redirect' => BASE_URL . 'login.php']);
}

$userId = current_user_id();
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity  = max(1, (int)($_POST['quantity'] ?? 1));

    $stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) json_response(['success' => false, 'message' => 'Product not found.'], 404);
    if ($product['stock'] < 1) json_response(['success' => false, 'message' => 'This product is out of stock.']);

    // upsert
    $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $newQty = min($product['stock'], $existing['quantity'] + $quantity);
        $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $existing['id']]);
    } else {
        $quantity = min($quantity, $product['stock']);
        $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)")->execute([$userId, $productId, $quantity]);
    }

    json_response(['success' => true, 'cart_count' => get_cart_count($pdo, $userId)]);
}

if ($action === 'update') {
    $cartId   = (int)($_POST['cart_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    // ensure the cart row belongs to this user, and clamp to stock
    $stmt = $pdo->prepare("SELECT c.id, p.stock FROM cart c JOIN products p ON p.id = c.product_id WHERE c.id = ? AND c.user_id = ?");
    $stmt->execute([$cartId, $userId]);
    $row = $stmt->fetch();
    if (!$row) json_response(['success' => false, 'message' => 'Cart item not found.'], 404);

    $quantity = min($quantity, $row['stock']);
    $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$quantity, $cartId]);
    json_response(['success' => true]);
}

if ($action === 'remove') {
    $cartId = (int)($_POST['cart_id'] ?? 0);
    $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?")->execute([$cartId, $userId]);
    json_response(['success' => true, 'cart_count' => get_cart_count($pdo, $userId)]);
}

json_response(['success' => false, 'message' => 'Invalid action.'], 400);
