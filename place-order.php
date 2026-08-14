<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/razorpay.php';

if (!is_logged_in()) json_response(['success' => false, 'message' => 'Please login.'], 401);
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_response(['success' => false, 'message' => 'Invalid request, please refresh.'], 400);

$userId = current_user_id();
$addressId = (int)($_POST['address_id'] ?? 0);
$paymentMethod = in_array($_POST['payment_method'] ?? '', ['razorpay', 'upi_demo', 'cod']) ? $_POST['payment_method'] : 'upi_demo';

$stmt = $pdo->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
$stmt->execute([$addressId, $userId]);
$address = $stmt->fetch();
if (!$address) json_response(['success' => false, 'message' => 'Please select a valid shipping address.']);

$items = get_cart_items($pdo, $userId);
if (!$items) json_response(['success' => false, 'message' => 'Your cart is empty.']);

// verify stock is still available
foreach ($items as $item) {
    if ($item['quantity'] > $item['stock']) {
        json_response(['success' => false, 'message' => "Sorry, {$item['name']} only has {$item['stock']} left in stock."]);
    }
}

$subtotal = calculate_cart_totals($items);
$discount = 0;
$couponCode = null;
if (!empty($_SESSION['coupon'])) {
    $result = apply_coupon($pdo, $_SESSION['coupon'], $subtotal);
    if ($result['valid']) {
        $discount = $result['discount'];
        $couponCode = $result['code'];
    }
}
$shipping = ($subtotal < FREE_SHIPPING_THRESHOLD) ? SHIPPING_FEE : 0;
$total = max(0, $subtotal - $discount) + $shipping;

try {
    $pdo->beginTransaction();

    $orderNumber = generate_order_number();
    $stmt = $pdo->prepare("
        INSERT INTO orders (order_number, user_id, address_id, subtotal, discount, coupon_code, shipping_fee, total,
                             payment_method, payment_status, order_status,
                             shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_pincode)
        VALUES (?,?,?,?,?,?,?,?,?, 'pending', 'placed', ?,?,?,?,?,?)
    ");
    $shippingAddressText = $address['address_line1'] . ($address['address_line2'] ? ', ' . $address['address_line2'] : '');
    $stmt->execute([
        $orderNumber, $userId, $addressId, $subtotal, $discount, $couponCode, $shipping, $total,
        $paymentMethod,
        $address['full_name'], $address['phone'], $shippingAddressText, $address['city'], $address['state'], $address['pincode']
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, total) VALUES (?,?,?,?,?,?,?)");
    $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
    foreach ($items as $item) {
        $price = $item['discount_price'] ?: $item['price'];
        $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['image'], $price, $item['quantity'], $price * $item['quantity']]);
        $stockStmt->execute([$item['quantity'], $item['product_id']]);
    }

    $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'placed', 'Order placed by customer')")->execute([$orderId]);

    if ($couponCode) {
        $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?")->execute([$couponCode]);
    }

    if ($paymentMethod === 'cod') {
        $pdo->prepare("UPDATE orders SET payment_status = 'pending' WHERE id = ?")->execute([$orderId]); // COD collected on delivery
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
        unset($_SESSION['coupon']);
        $pdo->commit();
        json_response(['success' => true, 'order_number' => $orderNumber, 'order_id' => $orderId]);
    }

    if ($paymentMethod === 'upi_demo') {
        // No external gateway call needed - order stays 'pending' until
        // mock-payment-confirm.php simulates the payment result.
        $pdo->commit();
        json_response([
            'success' => true,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'amount' => $total,
        ]);
    }

    // Razorpay flow: create a Razorpay order, keep our order as 'pending' until payment-callback verifies
    $amountInPaise = (int)round($total * 100);
    $rzpOrder = razorpay_create_order($amountInPaise, $orderNumber);

    if (!$rzpOrder || empty($rzpOrder['id'])) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Unable to initiate payment right now. Please check Razorpay API keys in config/config.php, or use UPI (Demo) / Cash on Delivery instead.']);
    }

    $pdo->prepare("UPDATE orders SET razorpay_order_id = ? WHERE id = ?")->execute([$rzpOrder['id'], $orderId]);
    $pdo->commit();

    json_response([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'razorpay_order_id' => $rzpOrder['id'],
        'amount' => $amountInPaise,
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success' => false, 'message' => 'Failed to place order. Please try again.'], 500);
}
