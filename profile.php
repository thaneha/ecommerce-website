<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'My Profile';
$userId = current_user_id();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$success = $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $name  = clean($_POST['name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        if ($name === '') {
            $error = 'Name cannot be empty.';
        } else {
            $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?")->execute([$name, $phone, $userId]);
            $_SESSION['user_name'] = $name;
            set_flash('success', 'Profile updated successfully.');
            redirect(BASE_URL . 'profile.php');
        }
    }

    if ($formType === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            set_flash('success', 'Password changed successfully.');
            redirect(BASE_URL . 'profile.php');
        }
    }

    if ($formType === 'address') {
        $fields = ['full_name','phone','address_line1','address_line2','city','state','pincode'];
        $vals = array_map(fn($f) => clean($_POST[$f] ?? ''), $fields);
        if (in_array('', array_diff($vals, [$vals[3]]), true)) { // line2 optional
            $error = 'Please fill all required address fields.';
        } else {
            $isDefault = isset($_POST['is_default']) ? 1 : 0;
            if ($isDefault) $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
            $stmt = $pdo->prepare("INSERT INTO addresses (user_id, full_name, phone, address_line1, address_line2, city, state, pincode, is_default) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$userId, ...$vals, $isDefault]);
            set_flash('success', 'Address added successfully.');
            redirect(BASE_URL . 'profile.php');
        }
    }
}

if (isset($_GET['delete_address'])) {
    $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?")->execute([(int)$_GET['delete_address'], $userId]);
    redirect(BASE_URL . 'profile.php');
}

$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="fw-bold mb-4"><i class="bi bi-person-circle"></i> My Profile</h3>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

  <ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-profile">Profile</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-address">Addresses</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-password">Change Password</a></li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="tab-profile">
      <div class="bg-white border rounded-3 p-4" style="max-width:500px;">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="profile">
          <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
          <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
          <button class="btn btn-primary" type="submit">Save Changes</button>
        </form>
      </div>
    </div>

    <div class="tab-pane fade" id="tab-address">
      <div class="row g-4">
        <div class="col-lg-6">
          <h6 class="fw-bold mb-3">Saved Addresses</h6>
          <?php foreach ($addresses as $addr): ?>
            <div class="border rounded-3 p-3 mb-2 bg-white">
              <div class="d-flex justify-content-between">
                <strong><?= e($addr['full_name']) ?> <?= $addr['is_default'] ? '<span class="badge bg-primary">Default</span>' : '' ?></strong>
                <a href="?delete_address=<?= $addr['id'] ?>" class="text-danger small" onclick="return confirm('Delete this address?')"><i class="bi bi-trash"></i></a>
              </div>
              <div class="text-muted small"><?= e($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . e($addr['address_line2']) : '' ?>, <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <?= e($addr['pincode']) ?></div>
              <div class="text-muted small">Phone: <?= e($addr['phone']) ?></div>
            </div>
          <?php endforeach; ?>
          <?php if (!$addresses): ?><p class="text-muted small">No saved addresses yet.</p><?php endif; ?>
        </div>
        <div class="col-lg-6">
          <h6 class="fw-bold mb-3">Add New Address</h6>
          <div class="bg-white border rounded-3 p-3">
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="form_type" value="address">
              <div class="mb-2"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name" required></div>
              <div class="mb-2"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone Number" required></div>
              <div class="mb-2"><input type="text" name="address_line1" class="form-control form-control-sm" placeholder="Address Line 1" required></div>
              <div class="mb-2"><input type="text" name="address_line2" class="form-control form-control-sm" placeholder="Address Line 2 (optional)"></div>
              <div class="row g-2 mb-2">
                <div class="col-4"><input type="text" name="city" class="form-control form-control-sm" placeholder="City" required></div>
                <div class="col-4"><input type="text" name="state" class="form-control form-control-sm" placeholder="State" required></div>
                <div class="col-4"><input type="text" name="pincode" class="form-control form-control-sm" placeholder="Pincode" required></div>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="is_default" id="isDefault">
                <label class="form-check-label small" for="isDefault">Set as default address</label>
              </div>
              <button class="btn btn-primary btn-sm w-100" type="submit">Save Address</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="tab-password">
      <div class="bg-white border rounded-3 p-4" style="max-width:500px;">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="password">
          <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
          <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required minlength="6"></div>
          <button class="btn btn-primary" type="submit">Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
