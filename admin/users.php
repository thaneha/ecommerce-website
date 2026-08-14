<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Users';

if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    if ($uid !== current_user_id()) { // prevent self-block
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $cur = $stmt->fetchColumn();
        $new = $cur === 'active' ? 'blocked' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$new, $uid]);
        set_flash('success', 'User status updated.');
    } else {
        set_flash('error', "You can't block your own account.");
    }
    redirect(ADMIN_URL . 'users.php');
}

$q = clean($_GET['q'] ?? '');
$where = '1=1'; $params = [];
if ($q !== '') { $where = "(name LIKE ? OR email LIKE ?)"; $params = ["%$q%","%$q%"]; }

$stmt = $pdo->prepare("
    SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
           (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id) AS total_spent
    FROM users u WHERE $where ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<form class="mb-3 d-flex gap-2" method="get">
  <input type="text" name="q" class="form-control" style="max-width:280px;" placeholder="Search by name or email..." value="<?= e($q) ?>">
  <button class="btn btn-outline-primary">Search</button>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Orders</th><th>Total Spent</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="fw-semibold"><?= e($u['name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge bg-<?= $u['role']==='admin'?'dark':'light text-dark border' ?>"><?= ucfirst($u['role']) ?></span></td>
          <td><?= $u['order_count'] ?></td>
          <td><?= format_price($u['total_spent']) ?></td>
          <td><span class="badge bg-<?= $u['status']==='active'?'success':'danger' ?>"><?= ucfirst($u['status']) ?></span></td>
          <td class="small text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td class="text-end">
            <a href="?toggle=<?= $u['id'] ?>" class="btn btn-sm btn-outline-<?= $u['status']==='active'?'danger':'success' ?>" onclick="return confirm('<?= $u['status']==='active' ? 'Block' : 'Unblock' ?> this user?')">
              <?= $u['status']==='active' ? 'Block' : 'Unblock' ?>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?><tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
