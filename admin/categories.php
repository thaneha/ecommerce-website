<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Categories';

// ---- Handle Create / Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

    if ($name === '') {
        set_flash('error', 'Category name is required.');
    } else {
        $slug = make_slug($name);
        // handle image upload
        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $imageName = 'cat_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . $imageName);
            }
        }

        if ($id > 0) {
            if ($imageName) {
                $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, status=?, image=? WHERE id=?")
                    ->execute([$name, $slug, $description, $status, $imageName, $id]);
            } else {
                $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, status=? WHERE id=?")
                    ->execute([$name, $slug, $description, $status, $id]);
            }
            set_flash('success', 'Category updated successfully.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image, status) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $slug, $description, $imageName, $status]);
            set_flash('success', 'Category added successfully.');
        }
    }
    redirect(ADMIN_URL . 'categories.php');
}

// ---- Handle Delete ----
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Category deleted.');
    redirect(ADMIN_URL . 'categories.php');
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCategory = $stmt->fetch();
}

$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
    FROM categories c ORDER BY c.created_at DESC
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header bg-white fw-bold"><?= $editCategory ? 'Edit Category' : 'Add New Category' ?></div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $editCategory['id'] ?? '' ?>">
          <div class="mb-3">
            <label class="form-label">Category Name</label>
            <input type="text" name="name" class="form-control" value="<?= e($editCategory['name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"><?= e($editCategory['description'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Image</label>
            <input type="file" name="image" class="form-control" accept="image/*">
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($editCategory['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($editCategory['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
          <button class="btn btn-primary w-100" type="submit"><?= $editCategory ? 'Update Category' : 'Add Category' ?></button>
          <?php if ($editCategory): ?><a href="categories.php" class="btn btn-outline-secondary w-100 mt-2">Cancel Edit</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white fw-bold">All Categories (<?= count($categories) ?>)</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Name</th><th>Products</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td class="fw-semibold"><?= e($cat['name']) ?></td>
              <td><?= $cat['product_count'] ?></td>
              <td><span class="badge bg-<?= $cat['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($cat['status']) ?></span></td>
              <td class="small text-muted"><?= date('d M Y', strtotime($cat['created_at'])) ?></td>
              <td class="text-end">
                <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <a href="?delete=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this category? Products in it will also be deleted.')"><i class="bi bi-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$categories): ?><tr><td colspan="5" class="text-center text-muted py-4">No categories yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
