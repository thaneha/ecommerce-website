<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/razorpay.php';

if (!is_logged_in()) json_response(['success' => false, 'message' => 'Please login.'], 401);
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_response(['success' => false, 'message' => 'Invalid request.'], 400);

$userId = current_user_id();
$orderId = (int)($_POST['order_id'] ?? 0);
$razorpayPaymentId = clean($_POST['razorpay_payment_id'] ?? '');
$razorpayOrderId   = clean($_POST['razorpay_order_id'] ?? '');
$razorpaySignature = clean($_POST['razorpay_signature'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) json_response(['success' => false, 'message' => 'Order not found.'], 404);

$valid = razorpay_verify_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature);

if ($valid) {
    $pdo->prepare("
        UPDATE orders SET payment_status = 'paid', razorpay_payment_id = ?, razorpay_signature = ?
        WHERE id = ?
    ")->execute([$razorpayPaymentId, $razorpaySignature, $orderId]);

    $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'placed', 'Payment received via Razorpay')")->execute([$orderId]);

    // clear cart & coupon now that payment is confirmed
    $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
    unset($_SESSION['coupon']);

    json_response(['success' => true]);
} else {
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
    json_response(['success' => false, 'message' => 'Payment verification failed.']);
}
