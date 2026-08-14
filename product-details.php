<?php
require_once __DIR__ . '/includes/bootstrap.php';

$slug = clean($_GET['slug'] ?? '');
if ($slug === '') redirect(BASE_URL . 'products.php');

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.id AS cat_id FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 'active'");
$stmt->execute([$slug]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    set_flash('error', 'Product not found.');
    redirect(BASE_URL . 'products.php');
}

// increment views (best-effort, ignore errors)
$pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$product['id']]);

$pageTitle = $product['name'];

// gallery images
$stmt = $pdo->prepare("SELECT image FROM product_images WHERE product_id = ?");
$stmt->execute([$product['id']]);
$gallery = array_column($stmt->fetchAll(), 'image');
array_unshift($gallery, $product['image']);
$gallery = array_filter($gallery);

// reviews
$stmt = $pdo->prepare("SELECT r.*, u.name AS user_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status='approved' ORDER BY r.created_at DESC");
$stmt->execute([$product['id']]);
$reviews = $stmt->fetchAll();
$avgRating = $reviews ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;

// has current user already reviewed?
$userReviewed = false;
$userPurchased = false;
if (is_logged_in()) {
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $stmt->execute([$product['id'], current_user_id()]);
    $userReviewed = (bool)$stmt->fetch();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = ? AND o.user_id = ? AND o.order_status != 'cancelled'");
    $stmt->execute([$product['id'], current_user_id()]);
    $userPurchased = (bool)$stmt->fetchColumn();
}

// related products
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.category_id = ? AND p.id != ? AND p.status='active' LIMIT 4");
$stmt->execute([$product['cat_id'], $product['id']]);
$related = $stmt->fetchAll();

$wishlistIds = [];
if (is_logged_in()) {
    $stmt2 = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt2->execute([current_user_id()]);
    $wishlistIds = array_column($stmt2->fetchAll(), 'product_id');
}
$inWishlist = in_array($product['id'], $wishlistIds);

$hasDiscount = !empty($product['discount_price']) && $product['discount_price'] < $product['price'];
$displayPrice = $hasDiscount ? $product['discount_price'] : $product['price'];

include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <nav aria-label="breadcrumb"><ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Home</a></li>
    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>products.php?category=<?= $product['cat_id'] ?>"><?= e($product['category_name']) ?></a></li>
    <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
  </ol></nav>

  <div class="row g-4">
    <div class="col-md-5">
      <div class="border rounded-3 bg-white p-3 text-center mb-2">
        <img id="mainImage" src="<?= product_image_url($product['image']) ?>" alt="<?= e($product['name']) ?>" class="img-fluid" style="max-height:380px;">
      </div>
      <?php if (count($gallery) > 1): ?>
      <div class="d-flex gap-2">
        <?php foreach ($gallery as $img): ?>
          <img src="<?= product_image_url($img) ?>" class="border rounded thumb-img" style="width:64px;height:64px;object-fit:cover;cursor:pointer;" onclick="document.getElementById('mainImage').src=this.src">
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-md-7">
      <span class="badge bg-light text-dark border mb-2"><?= e($product['category_name']) ?></span>
      <h2 class="fw-bold"><?= e($product['name']) ?></h2>
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="rating-stars"><?= render_stars($avgRating) ?></span>
        <span class="text-muted small"><?= $avgRating ?: 'No ratings' ?> (<?= count($reviews) ?> reviews)</span>
      </div>

      <div class="d-flex align-items-center gap-3 mb-3">
        <span class="fs-3 fw-bold"><?= format_price($displayPrice) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="fs-6 text-muted text-decoration-line-through"><?= format_price($product['price']) ?></span>
          <span class="badge bg-success"><?= round((($product['price']-$product['discount_price'])/$product['price'])*100) ?>% OFF</span>
        <?php endif; ?>
      </div>

      <p class="text-secondary"><?= nl2br(e($product['description'])) ?></p>

      <p class="mb-3">
        <?php if ($product['stock'] > 0): ?>
          <span class="text-success"><i class="bi bi-check-circle-fill"></i> In Stock (<?= $product['stock'] ?> available)</span>
        <?php else: ?>
          <span class="text-danger"><i class="bi bi-x-circle-fill"></i> Out of Stock</span>
        <?php endif; ?>
      </p>

      <?php if ($product['stock'] > 0): ?>
      <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
        <div class="qty-box input-group">
          <button class="btn btn-outline-secondary qty-dec" type="button">-</button>
          <input type="number" id="qty-<?= $product['id'] ?>" class="form-control text-center" value="1" min="1" max="<?= $product['stock'] ?>">
          <button class="btn btn-outline-secondary qty-inc" type="button">+</button>
        </div>
        <button class="btn btn-primary btn-lg btn-add-cart" data-product-id="<?= $product['id'] ?>"><i class="bi bi-cart-plus"></i> Add to Cart</button>
        <button class="btn btn-outline-danger btn-lg btn-wishlist <?= $inWishlist ? 'active' : '' ?>" data-product-id="<?= $product['id'] ?>">
          <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
        </button>
      </div>
      <?php endif; ?>

      <ul class="list-unstyled small text-muted">
        <li><i class="bi bi-truck"></i> Free shipping on orders above <?= format_price(FREE_SHIPPING_THRESHOLD) ?></li>
        <li><i class="bi bi-arrow-repeat"></i> 7-day easy returns</li>
        <li><i class="bi bi-shield-check"></i> 100% secure payment via Razorpay</li>
      </ul>
    </div>
  </div>

  <!-- Reviews -->
  <div class="row mt-5">
    <div class="col-lg-8">
      <h4 class="fw-bold mb-3">Customer Reviews (<?= count($reviews) ?>)</h4>

      <?php if (is_logged_in() && !$userReviewed): ?>
      <div class="card mb-4">
        <div class="card-body">
          <h6 class="fw-bold">Write a Review</h6>
          <form id="reviewForm">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <div class="mb-2">
              <div class="rating-input fs-4">
                <?php for ($i=1;$i<=5;$i++): ?>
                <i class="bi bi-star star-select" data-value="<?= $i ?>" style="cursor:pointer;color:#ccc;"></i>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="rating" id="ratingValue" value="0">
            </div>
            <textarea class="form-control mb-2" name="comment" rows="3" placeholder="Share your experience with this product..." required></textarea>
            <button class="btn btn-primary btn-sm" type="submit">Submit Review</button>
            <span id="reviewMsg" class="ms-2 small"></span>
          </form>
        </div>
      </div>
      <?php elseif (!is_logged_in()): ?>
        <p class="text-muted small">Please <a href="login.php">login</a> to write a review.</p>
      <?php endif; ?>

      <?php foreach ($reviews as $r): ?>
        <div class="border-bottom pb-3 mb-3">
          <div class="d-flex justify-content-between">
            <strong><?= e($r['user_name']) ?></strong>
            <span class="text-muted small"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
          </div>
          <div class="rating-stars mb-1"><?= render_stars($r['rating']) ?></div>
          <p class="mb-0 text-secondary"><?= nl2br(e($r['comment'])) ?></p>
        </div>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><p class="text-muted">No reviews yet. Be the first to review this product!</p><?php endif; ?>
    </div>
  </div>

  <?php if ($related): ?>
  <div class="mt-5">
    <h4 class="fw-bold mb-3">Related Products</h4>
    <div class="row g-4">
      <?php foreach ($related as $p): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
// star rating picker
document.querySelectorAll('.star-select').forEach(star => {
  star.addEventListener('click', function () {
    const val = this.dataset.value;
    document.getElementById('ratingValue').value = val;
    document.querySelectorAll('.star-select').forEach(s => {
      s.classList.toggle('bi-star-fill', s.dataset.value <= val);
      s.classList.toggle('bi-star', s.dataset.value > val);
      s.style.color = s.dataset.value <= val ? '#ffc107' : '#ccc';
    });
  });
});

const reviewForm = document.getElementById('reviewForm');
if (reviewForm) {
  reviewForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (document.getElementById('ratingValue').value === '0') {
      document.getElementById('reviewMsg').innerText = 'Please select a star rating.';
      document.getElementById('reviewMsg').className = 'ms-2 small text-danger';
      return;
    }
    fetch(BASE_URL + 'review-action.php', { method: 'POST', body: new FormData(reviewForm) })
      .then(r => r.json())
      .then(data => {
        document.getElementById('reviewMsg').innerText = data.message;
        document.getElementById('reviewMsg').className = 'ms-2 small ' + (data.success ? 'text-success' : 'text-danger');
        if (data.success) setTimeout(() => location.reload(), 1000);
      });
  });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
