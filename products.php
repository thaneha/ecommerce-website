<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Shop';

// ---- Read filters from query string ----
$q          = clean($_GET['q'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$minPrice   = is_numeric($_GET['min_price'] ?? '') ? (float)$_GET['min_price'] : null;
$maxPrice   = is_numeric($_GET['max_price'] ?? '') ? (float)$_GET['max_price'] : null;
$minRating  = (int)($_GET['rating'] ?? 0);
$sort       = $_GET['sort'] ?? 'newest';
$page       = (int)($_GET['page'] ?? 1);

// ---- Build WHERE clause dynamically using prepared statement placeholders ----
$where = ["p.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($categoryId > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryId;
}
if ($minPrice !== null) {
    $where[] = "COALESCE(p.discount_price, p.price) >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = "COALESCE(p.discount_price, p.price) <= ?";
    $params[] = $maxPrice;
}
$whereSql = implode(' AND ', $where);

$havingSql = '';
if ($minRating > 0) {
    $havingSql = "HAVING avg_rating >= $minRating";
}

$orderSql = match ($sort) {
    'price_low'  => 'ORDER BY display_price ASC',
    'price_high' => 'ORDER BY display_price DESC',
    'rating'     => 'ORDER BY avg_rating DESC',
    'popular'    => 'ORDER BY p.views DESC',
    default      => 'ORDER BY p.created_at DESC',
};

// ---- Count total for pagination ----
$countSql = "SELECT COUNT(*) FROM (
                SELECT p.id, (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating
                FROM products p WHERE $whereSql
              ) t " . ($minRating > 0 ? "WHERE COALESCE(avg_rating,0) >= $minRating" : "");
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$totalProducts = (int)$stmt->fetchColumn();

[$offset, $perPage, $page] = paginate($page, 12);
$totalPages = max(1, ceil($totalProducts / $perPage));

// ---- Fetch products ----
$sql = "
    SELECT p.*, c.name AS category_name,
           COALESCE(p.discount_price, p.price) AS display_price,
           (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE $whereSql
    $havingSql
    $orderSql
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name")->fetchAll();

$wishlistIds = [];
if (is_logged_in()) {
    $stmt2 = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt2->execute([current_user_id()]);
    $wishlistIds = array_column($stmt2->fetchAll(), 'product_id');
}

// helper to rebuild query string while overriding one param
function qs($override = []) {
    $params = array_merge($_GET, $override);
    return '?' . http_build_query($params);
}

include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <div class="row">
    <!-- Filters sidebar -->
    <div class="col-lg-3 mb-4">
      <div class="bg-white border rounded-3 p-3">
        <form method="get" action="products.php">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <h6 class="fw-bold mb-3">Category</h6>
          <div class="mb-3">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="category" value="0" id="cat0" <?= $categoryId === 0 ? 'checked' : '' ?> onchange="this.form.submit()">
              <label class="form-check-label" for="cat0">All Categories</label>
            </div>
            <?php foreach ($categories as $cat): ?>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="category" value="<?= $cat['id'] ?>" id="cat<?= $cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'checked' : '' ?> onchange="this.form.submit()">
              <label class="form-check-label" for="cat<?= $cat['id'] ?>"><?= e($cat['name']) ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <h6 class="fw-bold mb-2">Price Range</h6>
          <div class="row g-2 mb-3">
            <div class="col-6"><input type="number" class="form-control form-control-sm" name="min_price" placeholder="Min" value="<?= e($_GET['min_price'] ?? '') ?>"></div>
            <div class="col-6"><input type="number" class="form-control form-control-sm" name="max_price" placeholder="Max" value="<?= e($_GET['max_price'] ?? '') ?>"></div>
          </div>

          <h6 class="fw-bold mb-2">Minimum Rating</h6>
          <div class="mb-3">
            <?php for ($r = 4; $r >= 1; $r--): ?>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="rating" value="<?= $r ?>" id="rate<?= $r ?>" <?= $minRating === $r ? 'checked' : '' ?>>
              <label class="form-check-label" for="rate<?= $r ?>"><?= render_stars($r) ?> &amp; up</label>
            </div>
            <?php endfor; ?>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="rating" value="0" id="rate0" <?= $minRating === 0 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rate0">Any rating</label>
            </div>
          </div>

          <button class="btn btn-primary btn-sm w-100" type="submit">Apply Filters</button>
          <a href="products.php" class="btn btn-outline-secondary btn-sm w-100 mt-2">Clear All</a>
        </form>
      </div>
    </div>

    <!-- Product grid -->
    <div class="col-lg-9">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
          <?php if ($q): ?><h5 class="mb-0">Search results for "<?= e($q) ?>"</h5><?php else: ?><h5 class="mb-0">All Products</h5><?php endif; ?>
          <span class="text-muted small"><?= $totalProducts ?> products found</span>
        </div>
        <form method="get" class="d-flex align-items-center gap-2">
          <?php foreach ($_GET as $k => $v) { if ($k !== 'sort') echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">'; } ?>
          <label class="small text-muted mb-0">Sort by</label>
          <select name="sort" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top Rated</option>
            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
          </select>
        </form>
      </div>

      <div class="row g-4">
        <?php foreach ($products as $p): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
        <?php if (!$products): ?>
          <div class="col-12 text-center py-5">
            <i class="bi bi-search fs-1 text-muted"></i>
            <p class="text-muted mt-2">No products matched your filters.</p>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($totalPages > 1): ?>
      <nav class="mt-4">
        <ul class="pagination justify-content-center">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= qs(['page' => $i]) ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
