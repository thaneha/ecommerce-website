<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Orders';

// ---- Update order status ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['order_status'];
    $validStatuses = ['placed','processing','shipped','out_for_delivery','delivered','cancelled'];
    if (in_array($newStatus, $validStatuses)) {
        $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$newStatus, $orderId]);
        $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, ?, 'Updated by admin')")->execute([$orderId, $newStatus]);
        if ($newStatus === 'delivered') {
            $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_method = 'cod'")->execute([$orderId]);
        }
        set_flash('success', 'Order status updated.');
    }
    redirect(ADMIN_URL . 'orders.php');
}

$statusFilter = $_GET['status'] ?? '';
$where = '1=1'; $params = [];
if ($statusFilter) { $where = 'o.order_status = ?'; $params[] = $statusFilter; }

$stmt = $pdo->prepare("
    SELECT o.*, u.name AS customer_name, u.email AS customer_email,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o JOIN users u ON u.id = o.user_id
    WHERE $where ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$viewOrder = null; $viewItems = [];
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id = ?");
    $stmt->execute([(int)$_GET['view']]);
    $viewOrder = $stmt->fetch();
    if ($viewOrder) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$viewOrder['id']]);
        $viewItems = $stmt->fetchAll();
    }
}

$statusColors = ['placed'=>'secondary','processing'=>'info','shipped'=>'primary','out_for_delivery'=>'warning','delivered'=>'success','cancelled'=>'danger'];
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex gap-2 mb-3 flex-wrap">
  <a href="orders.php" class="btn btn-sm <?= !$statusFilter ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
  <?php foreach (['placed','processing','shipped','out_for_delivery','delivered','cancelled'] as $s): ?>
    <a href="?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter === $s ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= ucwords(str_replace('_',' ',$s)) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="fw-semibold"><?= e($o['order_number']) ?></td>
          <td><?= e($o['customer_name']) ?><br><span class="text-muted small"><?= e($o['customer_email']) ?></span></td>
          <td><?= $o['item_count'] ?></td>
          <td><?= format_price($o['total']) ?></td>
          <td>
            <span class="badge bg-<?= $o['payment_status']==='paid'?'success':($o['payment_status']==='failed'?'danger':'warning') ?>"><?= ucfirst($o['payment_status']) ?></span>
            <div class="small text-muted"><?= payment_method_label($o['payment_method']) ?></div>
          </td>
          <td><span class="badge bg-<?= $statusColors[$o['order_status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['order_status'])) ?></span></td>
          <td class="small text-muted"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
          <td class="text-end"><a href="?view=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="8" class="text-center text-muted py-4">No orders found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($viewOrder): ?>
<div class="modal fade show" style="display:block; background:rgba(0,0,0,.5);" id="orderModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Order <?= e($viewOrder['order_number']) ?></h5>
        <a href="orders.php<?= $statusFilter ? '?status='.$statusFilter : '' ?>" class="btn-close"></a>
      </div>
      <div class="modal-body">
        <div class="row mb-3">
          <div class="col-md-6">
            <strong>Customer:</strong> <?= e($viewOrder['customer_name']) ?> (<?= e($viewOrder['customer_email']) ?>)<br>
            <strong>Shipping Address:</strong><br>
            <?= e($viewOrder['shipping_name']) ?>, <?= e($viewOrder['shipping_address']) ?>,<br>
            <?= e($viewOrder['shipping_city']) ?>, <?= e($viewOrder['shipping_state']) ?> - <?= e($viewOrder['shipping_pincode']) ?><br>
            Phone: <?= e($viewOrder['shipping_phone']) ?>
          </div>
          <div class="col-md-6">
            <strong>Payment:</strong> <?= payment_method_label($viewOrder['payment_method']) ?> - <span class="badge bg-<?= $viewOrder['payment_status']==='paid'?'success':'warning' ?>"><?= ucfirst($viewOrder['payment_status']) ?></span><br>
            <?php if ($viewOrder['razorpay_payment_id']): ?><strong>Payment Reference ID:</strong> <?= e($viewOrder['razorpay_payment_id']) ?><br><?php endif; ?>
            <strong>Total:</strong> <?= format_price($viewOrder['total']) ?>
          </div>
        </div>

        <table class="table table-sm">
          <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
          <tbody>
          <?php foreach ($viewItems as $it): ?>
            <tr><td><?= e($it['product_name']) ?></td><td><?= $it['quantity'] ?></td><td><?= format_price($it['price']) ?></td><td><?= format_price($it['total']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <form method="post" class="d-flex gap-2 align-items-end mt-3">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
          <div class="flex-grow-1">
            <label class="form-label small">Update Order Status</label>
            <select name="order_status" class="form-select">
              <?php foreach (['placed','processing','shipped','out_for_delivery','delivered','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $viewOrder['order_status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary">Update Status</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
