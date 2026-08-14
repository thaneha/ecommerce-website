<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Sales Reports';

$fromDate = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$toDate   = $_GET['to'] ?? date('Y-m-d');

// ---- Summary cards ----
$stmt = $pdo->prepare("
    SELECT COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue, COALESCE(AVG(total),0) AS avg_order_value
    FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status != 'cancelled'
");
$stmt->execute([$fromDate, $toDate]);
$summary = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status = 'cancelled'");
$stmt->execute([$fromDate, $toDate]);
$cancelledCount = (int)$stmt->fetchColumn();

// ---- Daily sales trend ----
$stmt = $pdo->prepare("
    SELECT DATE(created_at) AS d, SUM(total) AS total, COUNT(*) AS cnt
    FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status != 'cancelled'
    GROUP BY DATE(created_at) ORDER BY d
");
$stmt->execute([$fromDate, $toDate]);
$dailySales = $stmt->fetchAll();
$chartLabels = array_map(fn($r) => date('d M', strtotime($r['d'])), $dailySales);
$chartData = array_map(fn($r) => (float)$r['total'], $dailySales);

// ---- Top selling products ----
$stmt = $pdo->prepare("
    SELECT oi.product_name, SUM(oi.quantity) AS qty_sold, SUM(oi.total) AS revenue
    FROM order_items oi JOIN orders o ON o.id = oi.order_id
    WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.order_status != 'cancelled'
    GROUP BY oi.product_id, oi.product_name
    ORDER BY qty_sold DESC LIMIT 8
");
$stmt->execute([$fromDate, $toDate]);
$topProducts = $stmt->fetchAll();

// ---- Sales by category ----
$stmt = $pdo->prepare("
    SELECT c.name AS category_name, SUM(oi.total) AS revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    JOIN products p ON p.id = oi.product_id
    JOIN categories c ON c.id = p.category_id
    WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.order_status != 'cancelled'
    GROUP BY c.id, c.name ORDER BY revenue DESC
");
$stmt->execute([$fromDate, $toDate]);
$categorySales = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<form method="get" class="d-flex gap-2 mb-4 align-items-end flex-wrap">
  <div><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($fromDate) ?>"></div>
  <div><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($toDate) ?>"></div>
  <button class="btn btn-sm btn-primary">Filter</button>
  <a href="reports.php" class="btn btn-sm btn-outline-secondary">Reset</a>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#ff6b35,#e6521f);">
      <div class="small">Total Revenue</div><h4 class="fw-bold mb-0"><?= format_price($summary['revenue']) ?></h4>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#3f51b5,#2c3a9e);">
      <div class="small">Orders</div><h4 class="fw-bold mb-0"><?= $summary['order_count'] ?></h4>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#00acc1,#00838f);">
      <div class="small">Avg. Order Value</div><h4 class="fw-bold mb-0"><?= format_price($summary['avg_order_value']) ?></h4>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card stat-card p-3" style="background:linear-gradient(135deg,#e53935,#b71c1c);">
      <div class="small">Cancelled Orders</div><h4 class="fw-bold mb-0"><?= $cancelledCount ?></h4>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white fw-bold">Revenue Trend</div>
      <div class="card-body"><canvas id="trendChart" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header bg-white fw-bold">Sales by Category</div>
      <div class="card-body"><canvas id="categoryChart" height="220"></canvas></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white fw-bold">Top Selling Products</div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Product</th><th>Units Sold</th><th>Revenue</th></tr></thead>
      <tbody>
        <?php foreach ($topProducts as $tp): ?>
          <tr><td><?= e($tp['product_name']) ?></td><td><?= $tp['qty_sold'] ?></td><td><?= format_price($tp['revenue']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$topProducts): ?><tr><td colspan="3" class="text-center text-muted py-4">No sales in this period.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('trendChart'), {
  type: 'bar',
  data: { labels: <?= json_encode($chartLabels) ?>, datasets: [{ label: 'Revenue (₹)', data: <?= json_encode($chartData) ?>, backgroundColor: '#ff6b35' }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('categoryChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_column($categorySales, 'category_name')) ?>,
    datasets: [{ data: <?= json_encode(array_map('floatval', array_column($categorySales, 'revenue'))) ?>,
      backgroundColor: ['#ff6b35','#3f51b5','#00acc1','#43a047','#e53935','#8e24aa','#fdd835'] }]
  },
  options: { plugins: { legend: { position: 'bottom' } } }
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
