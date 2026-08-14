<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect(BASE_URL . 'index.php');
$pageTitle = 'Login';
$errors = [];
$redirectTo = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] === 'blocked') {
            $errors[] = 'Your account has been blocked. Please contact support.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect(BASE_URL . clean($redirectTo));
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="bg-white border rounded-3 p-4 p-md-5">
        <h3 class="fw-bold mb-1 text-center">Welcome Back</h3>
        <p class="text-muted text-center mb-4">Login to your ShopEase account</p>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
          </div>
          <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Login</button>
        </form>
        <p class="text-center mt-3 mb-1 small">Don't have an account? <a href="register.php">Register here</a></p>
        <p class="text-center small text-muted">Demo: john@example.com / Customer@123</p>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
