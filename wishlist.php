<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'My Wishlist';

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name,
           (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM wishlist w
    JOIN products p ON p.id = w.product_id
    JOIN categories c ON c.id = p.category_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([current_user_id()]);
$products = $stmt->fetchAll();
$wishlistIds = array_column($products, 'id');

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="fw-bold mb-4"><i class="bi bi-heart"></i> My Wishlist</h3>
  <?php if (!$products): ?>
    <div class="text-center py-5">
      <i class="bi bi-heart fs-1 text-muted"></i>
      <p class="text-muted mt-2">Your wishlist is empty.</p>
      <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($products as $p): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
