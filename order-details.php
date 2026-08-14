<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'Order Details';

$orderNumber = clean($_GET['order'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
$stmt->execute([$orderNumber, current_user_id()]);
$order = $stmt->fetch();
if (!$order) { set_flash('error', 'Order not found.'); redirect(BASE_URL . 'orders.php'); }

$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

// handle cancellation request
if (isset($_GET['cancel']) && in_array($order['order_status'], ['placed', 'processing'])) {
    $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?")->execute([$order['id']]);
    $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'cancelled', 'Cancelled by customer')")->execute([$order['id']]);
    // restock items
    foreach ($items as $it) {
        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$it['quantity'], $it['product_id']]);
    }
    set_flash('success', 'Order cancelled successfully.');
    redirect(BASE_URL . 'order-details.php?order=' . $orderNumber);
}

$timelineSteps = ['placed', 'processing', 'shipped', 'out_for_delivery', 'delivered'];
$currentIndex = array_search($order['order_status'], $timelineSteps);

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="fw-bold mb-0">Order <?= e($order['order_number']) ?></h3>
    <?php if (in_array($order['order_status'], ['placed','processing'])): ?>
      <a href="?order=<?= e($orderNumber) ?>&cancel=1" class="btn btn-outline-danger btn-sm" onclick="return confirm('Cancel this order?')">Cancel Order</a>
    <?php endif; ?>
  </div>

  <?php if (isset($_GET['payment']) && $_GET['payment'] === 'failed'): ?>
    <div class="alert alert-danger">Payment failed or was not completed. You can retry payment or contact support.</div>
  <?php endif; ?>

  <?php if ($order['order_status'] === 'cancelled'): ?>
    <div class="alert alert-danger">This order was cancelled.</div>
  <?php else: ?>
  <div class="bg-white border rounded-3 p-4 mb-4">
    <div class="order-timeline d-flex">
      <?php foreach ($timelineSteps as $i => $step): ?>
        <div class="step <?= $i <= $currentIndex ? 'done' : '' ?>">
          <div class="line"></div>
          <div class="dot"><i class="bi bi-check"></i></div>
          <div class="small"><?= ucwords(str_replace('_',' ',$step)) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="bg-white border rounded-3">
        <?php foreach ($items as $item): ?>
        <div class="d-flex align-items-center p-3 border-bottom gap-3">
          <img src="<?= product_image_url($item['product_image']) ?>" style="width:64px;height:64px;object-fit:contain;" class="border rounded">
          <div class="flex-grow-1">
            <div class="fw-semibold"><?= e($item['product_name']) ?></div>
            <div class="text-muted small">Qty: <?= $item['quantity'] ?> &times; <?= format_price($item['price']) ?></div>
          </div>
          <div class="fw-bold"><?= format_price($item['total']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="bg-white border rounded-3 p-4 mb-3">
        <h6 class="fw-bold mb-2">Shipping Address</h6>
        <p class="mb-0 text-muted small"><?= e($order['shipping_name']) ?><br><?= e($order['shipping_address']) ?><br><?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> - <?= e($order['shipping_pincode']) ?><br>Phone: <?= e($order['shipping_phone']) ?></p>
      </div>
      <div class="bg-white border rounded-3 p-4">
        <h6 class="fw-bold mb-2">Payment Summary</h6>
        <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><span><?= format_price($order['subtotal']) ?></span></div>
        <?php if ($order['discount'] > 0): ?><div class="d-flex justify-content-between small mb-1 text-success"><span>Discount</span><span>-<?= format_price($order['discount']) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between small mb-1"><span>Shipping</span><span><?= $order['shipping_fee'] > 0 ? format_price($order['shipping_fee']) : 'FREE' ?></span></div>
        <hr>
        <div class="d-flex justify-content-between fw-bold mb-2"><span>Total</span><span><?= format_price($order['total']) ?></span></div>
        <div class="small text-muted">Payment Method: <?= payment_method_label($order['payment_method']) ?></div>
        <div class="small text-muted">Payment Status: <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning') ?>"><?= ucfirst($order['payment_status']) ?></span></div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
