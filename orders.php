<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'My Orders';

$stmt = $pdo->prepare("
    SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC
");
$stmt->execute([current_user_id()]);
$orders = $stmt->fetchAll();

$statusColors = [
    'placed' => 'secondary', 'processing' => 'info', 'shipped' => 'primary',
    'out_for_delivery' => 'warning', 'delivered' => 'success', 'cancelled' => 'danger',
];

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="fw-bold mb-4"><i class="bi bi-box-seam"></i> My Orders</h3>

  <?php if (!$orders): ?>
    <div class="text-center py-5">
      <i class="bi bi-bag fs-1 text-muted"></i>
      <p class="text-muted mt-2">You haven't placed any orders yet.</p>
      <a href="products.php" class="btn btn-primary">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="bg-white border rounded-3">
      <?php foreach ($orders as $o): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center p-3 border-bottom gap-2">
        <div>
          <a href="order-details.php?order=<?= e($o['order_number']) ?>" class="fw-bold text-decoration-none"><?= e($o['order_number']) ?></a>
          <div class="text-muted small">Placed on <?= date('d M Y', strtotime($o['created_at'])) ?> &middot; <?= $o['item_count'] ?> item(s)</div>
        </div>
        <div class="text-end">
          <span class="badge bg-<?= $statusColors[$o['order_status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['order_status'])) ?></span>
          <div class="fw-bold mt-1"><?= format_price($o['total']) ?></div>
        </div>
        <a href="order-details.php?order=<?= e($o['order_number']) ?>" class="btn btn-sm btn-outline-primary">Track Order</a>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
