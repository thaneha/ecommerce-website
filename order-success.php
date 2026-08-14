<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'Order Confirmed';

$orderNumber = clean($_GET['order'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
$stmt->execute([$orderNumber, current_user_id()]);
$order = $stmt->fetch();
if (!$order) redirect(BASE_URL . 'orders.php');

include __DIR__ . '/includes/header.php';
?>
<div class="container my-5 text-center">
  <i class="bi bi-check-circle-fill text-success" style="font-size:5rem;"></i>
  <h2 class="fw-bold mt-3">Order Placed Successfully!</h2>
  <p class="text-muted">Thank you for shopping with ShopEase. Your order number is <strong><?= e($order['order_number']) ?></strong>.</p>
  <p class="text-muted">
    Payment: <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'warning' ?>"><?= ucfirst($order['payment_status']) ?></span>
    &nbsp; Method: <?= payment_method_label($order['payment_method']) ?>
  </p>
  <div class="mt-4">
    <a href="order-details.php?order=<?= e($order['order_number']) ?>" class="btn btn-primary">View Order Details</a>
    <a href="products.php" class="btn btn-outline-secondary">Continue Shopping</a>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
