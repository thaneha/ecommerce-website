<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Reviews';

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Review deleted.');
    redirect(ADMIN_URL . 'reviews.php');
}

$reviews = $pdo->query("
    SELECT r.*, u.name AS user_name, p.name AS product_name, p.slug
    FROM reviews r JOIN users u ON u.id=r.user_id JOIN products p ON p.id=r.product_id
    ORDER BY r.created_at DESC
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td><a href="<?= BASE_URL ?>product-details.php?slug=<?= e($r['slug']) ?>" target="_blank"><?= e($r['product_name']) ?></a></td>
          <td><?= e($r['user_name']) ?></td>
          <td><?= render_stars($r['rating']) ?></td>
          <td class="small" style="max-width:300px;"><?= e($r['comment']) ?></td>
          <td class="small text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
          <td class="text-end"><a href="?delete=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this review?')"><i class="bi bi-trash"></i></a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><tr><td colspan="6" class="text-center text-muted py-4">No reviews yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
