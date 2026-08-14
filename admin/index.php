<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Dashboard';

$totalSales   = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status = 'paid' OR payment_method = 'cod'")->fetchColumn();
$totalOrders  = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalProducts= (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pendingOrders= (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('placed','processing')")->fetchColumn();
$lowStock     = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 10 AND stock > 0")->fetchColumn();
$outOfStock   = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();

$recentOrders = $pdo->query("
    SELECT o.*, u.name AS customer_name FROM orders o
    JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

// last 7 days sales for mini chart
$salesTrend = $pdo->query("
    SELECT DATE(created_at) AS d, SUM(total) AS total
    FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at) ORDER BY d
")->fetchAll();
$trendLabels = []; $trendData = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $trendLabels[] = date('d M', strtotime($d));
    $match = array_values(array_filter($salesTrend, fn($r) => $r['d'] === $d));
    $trendData[] = $match ? (float)$match[0]['total'] : 0;
}

$statusColors = ['placed'=>'secondary','processing'=>'info','shipped'=>'primary','out_for_delivery'=>'warning','delivered'=>'success','cancelled'=>'danger'];

include __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#ff6b35,#e6521f);">
      <div class="d-flex justify-content-between"><div><div class="small">Total Sales</div><h4 class="fw-bold mb-0"><?= format_price($totalSales) ?></h4></div><i class="bi bi-currency-rupee icon"></i></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#3f51b5,#2c3a9e);">
      <div class="d-flex justify-content-between"><div><div class="small">Total Orders</div><h4 class="fw-bold mb-0"><?= $totalOrders ?></h4></div><i class="bi bi-receipt icon"></i></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#00acc1,#00838f);">
      <div class="d-flex justify-content-between"><div><div class="small">Customers</div><h4 class="fw-bold mb-0"><?= $totalUsers ?></h4></div><i class="bi bi-people icon"></i></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#43a047,#2e7d32);">
      <div class="d-flex justify-content-between"><div><div class="small">Products</div><h4 class="fw-bold mb-0"><?= $totalProducts ?></h4></div><i class="bi bi-box-seam icon"></i></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="alert alert-warning mb-0 d-flex justify-content-between align-items-center">
      <span><i class="bi bi-hourglass-split"></i> Pending Orders</span><strong><?= $pendingOrders ?></strong>
    </div>
  </div>
  <div class="col-md-4">
    <div class="alert alert-info mb-0 d-flex justify-content-between align-items-center">
      <span><i class="bi bi-exclamation-triangle"></i> Low Stock (&le;10)</span><strong><?= $lowStock ?></strong>
    </div>
  </div>
  <div class="col-md-4">
    <div class="alert alert-danger mb-0 d-flex justify-content-between align-items-center">
      <span><i class="bi bi-x-circle"></i> Out of Stock</span><strong><?= $outOfStock ?></strong>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header bg-white fw-bold">Sales Trend (Last 7 Days)</div>
      <div class="card-body"><canvas id="salesChart" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header bg-white fw-bold d-flex justify-content-between">Recent Orders <a href="orders.php" class="small">View all</a></div>
      <div class="list-group list-group-flush">
        <?php foreach ($recentOrders as $o): ?>
        <a href="orders.php?view=<?= $o['id'] ?>" class="list-group-item d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold small"><?= e($o['order_number']) ?></div>
            <div class="text-muted small"><?= e($o['customer_name']) ?></div>
          </div>
          <div class="text-end">
            <span class="badge bg-<?= $statusColors[$o['order_status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['order_status'])) ?></span>
            <div class="small fw-bold"><?= format_price($o['total']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
        <?php if (!$recentOrders): ?><div class="list-group-item text-muted small">No orders yet.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($trendLabels) ?>,
    datasets: [{
      label: 'Sales (₹)',
      data: <?= json_encode($trendData) ?>,
      borderColor: '#ff6b35',
      backgroundColor: 'rgba(255,107,53,0.1)',
      fill: true, tension: 0.3
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
