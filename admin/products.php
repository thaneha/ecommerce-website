<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Products';

// ---- Create / Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $description = clean($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $discountPrice = $_POST['discount_price'] !== '' ? (float)$_POST['discount_price'] : null;
    $stock = (int)($_POST['stock'] ?? 0);
    $sku = clean($_POST['sku'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $featured = isset($_POST['featured']) ? 1 : 0;

    if ($name === '' || $categoryId < 1 || $price <= 0) {
        set_flash('error', 'Please fill all required fields correctly.');
        redirect(ADMIN_URL . 'products.php');
    }

    $slug = make_slug($name) . '-' . substr(md5(uniqid()), 0, 5);

    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp'])) {
            $imageName = 'prod_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . $imageName);
        }
    }

    if ($id > 0) {
        if ($imageName) {
            $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, discount_price=?, stock=?, sku=?, image=?, status=?, featured=? WHERE id=?")
                ->execute([$categoryId, $name, $description, $price, $discountPrice, $stock, $sku, $imageName, $status, $featured, $id]);
        } else {
            $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, discount_price=?, stock=?, sku=?, status=?, featured=? WHERE id=?")
                ->execute([$categoryId, $name, $description, $price, $discountPrice, $stock, $sku, $status, $featured, $id]);
        }
        set_flash('success', 'Product updated successfully.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, slug, description, price, discount_price, stock, sku, image, status, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$categoryId, $name, $slug, $description, $price, $discountPrice, $stock, $sku, $imageName, $status, $featured]);
        set_flash('success', 'Product added successfully.');
    }
    redirect(ADMIN_URL . 'products.php');
}

// ---- Delete ----
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Product deleted.');
    redirect(ADMIN_URL . 'products.php');
}

// ---- Quick stock update ----
if (isset($_POST['quick_stock_id']) && verify_csrf($_POST['csrf_token'] ?? '')) {
    $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?")->execute([(int)$_POST['quick_stock_value'], (int)$_POST['quick_stock_id']]);
    set_flash('success', 'Stock updated.');
    redirect(ADMIN_URL . 'products.php');
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editProduct = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// ---- List with search/filter ----
$q = clean($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = "p.name LIKE ?"; $params[] = "%$q%"; }
if ($catFilter > 0) { $where[] = "p.category_id = ?"; $params[] = $catFilter; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE $whereSql ORDER BY p.created_at DESC");
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <form class="d-flex gap-2" method="get">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search products..." value="<?= e($q) ?>" style="width:200px;">
    <select name="cat" class="form-select form-select-sm" style="width:160px;" onchange="this.form.submit()">
      <option value="0">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
  </form>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()"><i class="bi bi-plus-lg"></i> Add Product</button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><img src="<?= product_image_url($p['image']) ?>" style="width:44px;height:44px;object-fit:contain;" class="border rounded"></td>
          <td class="fw-semibold"><?= e($p['name']) ?><?php if ($p['featured']): ?> <span class="badge bg-warning text-dark">Featured</span><?php endif; ?></td>
          <td><?= e($p['category_name']) ?></td>
          <td>
            <?= format_price($p['discount_price'] ?: $p['price']) ?>
            <?php if ($p['discount_price']): ?><br><small class="text-muted text-decoration-line-through"><?= format_price($p['price']) ?></small><?php endif; ?>
          </td>
          <td>
            <form method="post" class="d-flex gap-1 align-items-center">
              <?= csrf_field() ?>
              <input type="hidden" name="quick_stock_id" value="<?= $p['id'] ?>">
              <input type="number" name="quick_stock_value" value="<?= $p['stock'] ?>" class="form-control form-control-sm" style="width:70px;" min="0">
              <button class="btn btn-sm btn-outline-secondary" title="Update stock"><i class="bi bi-check"></i></button>
            </form>
            <?php if ($p['stock'] == 0): ?><span class="badge bg-danger mt-1">Out of stock</span><?php elseif ($p['stock'] <= 10): ?><span class="badge bg-warning text-dark mt-1">Low stock</span><?php endif; ?>
          </td>
          <td><span class="badge bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($p['status']) ?></span></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary" onclick='editProduct(<?= json_encode($p) ?>)'><i class="bi bi-pencil"></i></button>
            <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$products): ?><tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="f_id">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Add Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Product Name</label>
              <input type="text" name="name" id="f_name" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Category</label>
              <select name="category_id" id="f_category" class="form-select" required>
                <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" id="f_description" class="form-control" rows="3"></textarea>
            </div>
            <div class="col-md-3">
              <label class="form-label">Price (₹)</label>
              <input type="number" step="0.01" name="price" id="f_price" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Discount Price (₹)</label>
              <input type="number" step="0.01" name="discount_price" id="f_discount_price" class="form-control">
            </div>
            <div class="col-md-3">
              <label class="form-label">Stock Qty</label>
              <input type="number" name="stock" id="f_stock" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">SKU</label>
              <input type="text" name="sku" id="f_sku" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Image</label>
              <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" id="f_status" class="form-select">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="featured" id="f_featured">
                <label class="form-check-label" for="f_featured">Featured Product</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Product</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function resetForm() {
  document.getElementById('modalTitle').innerText = 'Add Product';
  document.getElementById('f_id').value = '';
  document.getElementById('f_name').value = '';
  document.getElementById('f_description').value = '';
  document.getElementById('f_price').value = '';
  document.getElementById('f_discount_price').value = '';
  document.getElementById('f_stock').value = '';
  document.getElementById('f_sku').value = '';
  document.getElementById('f_featured').checked = false;
  document.getElementById('f_status').value = 'active';
}
function editProduct(p) {
  document.getElementById('modalTitle').innerText = 'Edit Product';
  document.getElementById('f_id').value = p.id;
  document.getElementById('f_name').value = p.name;
  document.getElementById('f_category').value = p.category_id;
  document.getElementById('f_description').value = p.description;
  document.getElementById('f_price').value = p.price;
  document.getElementById('f_discount_price').value = p.discount_price || '';
  document.getElementById('f_stock').value = p.stock;
  document.getElementById('f_sku').value = p.sku;
  document.getElementById('f_status').value = p.status;
  document.getElementById('f_featured').checked = p.featured == 1;
  new bootstrap.Modal(document.getElementById('productModal')).show();
}
<?php if ($editProduct): ?>
document.addEventListener('DOMContentLoaded', () => editProduct(<?= json_encode($editProduct) ?>));
<?php endif; ?>
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
