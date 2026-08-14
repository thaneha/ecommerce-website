<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(clean($_POST['code'] ?? ''));
    $type = in_array($_POST['type'] ?? '', ['percent','flat']) ? $_POST['type'] : 'percent';
    $value = (float)($_POST['value'] ?? 0);
    $minOrder = (float)($_POST['min_order_amount'] ?? 0);
    $maxDiscount = $_POST['max_discount'] !== '' ? (float)$_POST['max_discount'] : null;
    $usageLimit = $_POST['usage_limit'] !== '' ? (int)$_POST['usage_limit'] : null;
    $expiresAt = $_POST['expires_at'] !== '' ? $_POST['expires_at'] : null;
    $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

    if ($code === '' || $value <= 0) {
        set_flash('error', 'Please fill in coupon code and value.');
    } else {
        if ($id > 0) {
            $pdo->prepare("UPDATE coupons SET code=?, type=?, value=?, min_order_amount=?, max_discount=?, usage_limit=?, expires_at=?, status=? WHERE id=?")
                ->execute([$code, $type, $value, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $status, $id]);
            set_flash('success', 'Coupon updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO coupons (code, type, value, min_order_amount, max_discount, usage_limit, expires_at, status) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$code, $type, $value, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $status]);
            set_flash('success', 'Coupon created.');
        }
    }
    redirect(ADMIN_URL . 'coupons.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Coupon deleted.');
    redirect(ADMIN_URL . 'coupons.php');
}

$editCoupon = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCoupon = $stmt->fetch();
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header bg-white fw-bold"><?= $editCoupon ? 'Edit Coupon' : 'Create Coupon' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $editCoupon['id'] ?? '' ?>">
          <div class="mb-2"><label class="form-label">Coupon Code</label><input type="text" name="code" class="form-control" value="<?= e($editCoupon['code'] ?? '') ?>" required></div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Type</label>
              <select name="type" class="form-select">
                <option value="percent" <?= ($editCoupon['type'] ?? '') === 'percent' ? 'selected' : '' ?>>Percentage</option>
                <option value="flat" <?= ($editCoupon['type'] ?? '') === 'flat' ? 'selected' : '' ?>>Flat Amount</option>
              </select>
            </div>
            <div class="col-6"><label class="form-label">Value</label><input type="number" step="0.01" name="value" class="form-control" value="<?= e($editCoupon['value'] ?? '') ?>" required></div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label">Min Order (₹)</label><input type="number" step="0.01" name="min_order_amount" class="form-control" value="<?= e($editCoupon['min_order_amount'] ?? 0) ?>"></div>
            <div class="col-6"><label class="form-label">Max Discount (₹)</label><input type="number" step="0.01" name="max_discount" class="form-control" value="<?= e($editCoupon['max_discount'] ?? '') ?>"></div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label">Usage Limit</label><input type="number" name="usage_limit" class="form-control" value="<?= e($editCoupon['usage_limit'] ?? '') ?>"></div>
            <div class="col-6"><label class="form-label">Expiry Date</label><input type="date" name="expires_at" class="form-control" value="<?= e($editCoupon['expires_at'] ?? '') ?>"></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($editCoupon['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($editCoupon['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
          <button class="btn btn-primary w-100"><?= $editCoupon ? 'Update Coupon' : 'Create Coupon' ?></button>
          <?php if ($editCoupon): ?><a href="coupons.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Used</th><th>Expires</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($coupons as $c): ?>
            <tr>
              <td class="fw-bold"><?= e($c['code']) ?></td>
              <td><?= $c['type'] === 'percent' ? $c['value'].'%' : format_price($c['value']) ?></td>
              <td><?= format_price($c['min_order_amount']) ?></td>
              <td><?= $c['used_count'] ?><?= $c['usage_limit'] ? ' / '.$c['usage_limit'] : '' ?></td>
              <td class="small"><?= $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : 'Never' ?></td>
              <td><span class="badge bg-<?= $c['status']==='active'?'success':'secondary' ?>"><?= ucfirst($c['status']) ?></span></td>
              <td class="text-end">
                <a href="?edit=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <a href="?delete=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this coupon?')"><i class="bi bi-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$coupons): ?><tr><td colspan="7" class="text-center text-muted py-4">No coupons yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
