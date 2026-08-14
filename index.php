<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Home';

$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name LIMIT 6")->fetchAll();

$featured = $pdo->query("
    SELECT p.*, c.name AS category_name,
           (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM products p JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'active' AND p.featured = 1
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

$latest = $pdo->query("
    SELECT p.*, c.name AS category_name,
           (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM products p JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'active'
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

$wishlistIds = [];
if (is_logged_in()) {
    $stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt->execute([current_user_id()]);
    $wishlistIds = array_column($stmt->fetchAll(), 'product_id');
}

include __DIR__ . '/includes/header.php';
?>

<div class="container mt-4">
  <div class="hero p-4 p-md-5">
    <div class="row align-items-center">
      <div class="col-md-7">
        <span class="badge bg-primary mb-2">New Season Sale</span>
        <h1 class="display-6">Everything you need, delivered to your door.</h1>
        <p class="text-secondary mb-4">Shop electronics, fashion, home essentials and more at unbeatable prices.</p>
        <a href="products.php" class="btn btn-primary btn-lg">Shop Now <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-md-5 d-none d-md-block text-center">
        <i class="bi bi-bag-heart" style="font-size: 9rem; color:#ff6b3555;"></i>
      </div>
    </div>
  </div>
</div>

<div class="container mt-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Shop by Category</h3>
    <a href="products.php" class="small">View all &rarr;</a>
  </div>
  <div class="row g-3">
    <?php
    $icons = ['bi-laptop','bi-bag','bi-house-door','bi-book','bi-bicycle','bi-flower1'];
    foreach ($categories as $i => $cat): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="products.php?category=<?= $cat['id'] ?>" class="category-card">
          <i class="bi <?= $icons[$i % count($icons)] ?>"></i>
          <div class="mt-2 fw-semibold"><?= e($cat['name']) ?></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="container mt-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Featured Products</h3>
    <a href="products.php" class="small">View all &rarr;</a>
  </div>
  <div class="row g-4">
    <?php foreach ($featured as $p): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
    <?php if (!$featured): ?><p class="text-muted">No featured products yet.</p><?php endif; ?>
  </div>
</div>

<div class="container mt-5 mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">New Arrivals</h3>
    <a href="products.php" class="small">View all &rarr;</a>
  </div>
  <div class="row g-4">
    <?php foreach ($latest as $p): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
