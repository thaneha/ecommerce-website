<?php
/**
 * Cart & wishlist data-access helpers.
 * Cart/wishlist are persisted per logged-in user in the database.
 */

/** Get all cart items (with product data) for a user */
function get_cart_items(PDO $pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.slug, p.image,
               p.price, p.discount_price, p.stock
        FROM cart c
        JOIN products p ON p.id = c.product_id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** Total number of items (sum of quantities) in a user's cart */
function get_cart_count(PDO $pdo, $userId) {
    if (!$userId) return 0;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/** Number of items in wishlist */
function get_wishlist_count(PDO $pdo, $userId) {
    if (!$userId) return 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/** Compute cart totals: subtotal, item count */
function calculate_cart_totals(array $items) {
    $subtotal = 0;
    foreach ($items as $item) {
        $price = $item['discount_price'] ?: $item['price'];
        $subtotal += $price * $item['quantity'];
    }
    return $subtotal;
}

/**
 * Validate & apply a coupon code against a subtotal.
 * Returns ['valid' => bool, 'message' => string, 'discount' => float, 'code' => string]
 */
function apply_coupon(PDO $pdo, $code, $subtotal) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active'");
    $stmt->execute([strtoupper(trim($code))]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'message' => 'Invalid or expired coupon code.', 'discount' => 0];
    }
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < strtotime(date('Y-m-d'))) {
        return ['valid' => false, 'message' => 'This coupon has expired.', 'discount' => 0];
    }
    if ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
        return ['valid' => false, 'message' => 'This coupon has reached its usage limit.', 'discount' => 0];
    }
    if ($subtotal < $coupon['min_order_amount']) {
        return ['valid' => false, 'message' => 'Minimum order of ' . format_price($coupon['min_order_amount']) . ' required for this coupon.', 'discount' => 0];
    }

    if ($coupon['type'] === 'percent') {
        $discount = $subtotal * ($coupon['value'] / 100);
        if ($coupon['max_discount']) {
            $discount = min($discount, $coupon['max_discount']);
        }
    } else {
        $discount = $coupon['value'];
    }
    $discount = min($discount, $subtotal);

    return ['valid' => true, 'message' => 'Coupon applied successfully!', 'discount' => round($discount, 2), 'code' => $coupon['code']];
}
