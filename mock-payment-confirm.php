<?php
/**
 * Mock UPI Payment Gateway (DEMO ONLY - no real money, no external API).
 *
 * This exists so the checkout flow can be demonstrated end-to-end
 * (QR code, UPI ID, "Pay" confirmation) without needing a real payment
 * gateway account, which typically requires business KYC/PAN verification.
 *
 * In a real deployment you would replace this with a verified gateway
 * (Razorpay, Cashfree, PayU, etc.) once KYC is complete - the order/cart
 * logic here mirrors payment-callback.php exactly, so swapping it later
 * is a drop-in change.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) json_response(['success' => false, 'message' => 'Please login.'], 401);
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_response(['success' => false, 'message' => 'Invalid request.'], 400);

$userId = current_user_id();
$orderId = (int)($_POST['order_id'] ?? 0);
$simulateResult = $_POST['result'] ?? 'success'; // 'success' or 'failure' - lets you demo both paths

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_method = 'upi_demo'");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) json_response(['success' => false, 'message' => 'Order not found.'], 404);
if ($order['payment_status'] === 'paid') json_response(['success' => true, 'already_paid' => true]);

if ($simulateResult === 'success') {
    // generate a fake but realistic-looking UPI transaction reference
    $fakeTxnId = 'UPI' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $pdo->prepare("UPDATE orders SET payment_status = 'paid', razorpay_payment_id = ? WHERE id = ?")
        ->execute([$fakeTxnId, $orderId]);

    $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'placed', 'Payment received via UPI (Demo Gateway)')")
        ->execute([$orderId]);

    $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
    unset($_SESSION['coupon']);

    json_response(['success' => true, 'txn_id' => $fakeTxnId]);
} else {
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
    json_response(['success' => false, 'message' => 'Payment failed or was cancelled (simulated).']);
}
