<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (is_admin()) redirect(ADMIN_URL . 'index.php');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid admin credentials.';
        } else {
            login_user($user);
            redirect(ADMIN_URL . 'index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>body{background:#1c2331;font-family:'Poppins',sans-serif;} .login-card{max-width:400px;margin:10vh auto;}</style>
</head>
<body>
<div class="container">
  <div class="card login-card shadow border-0">
    <div class="card-body p-4">
      <h3 class="text-center fw-bold mb-1">Shop<span class="text-primary">Ease</span></h3>
      <p class="text-center text-muted mb-4">Admin Panel Login</p>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Admin Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-primary w-100" type="submit">Login</button>
      </form>
      <p class="text-center small text-muted mt-3 mb-0">Demo: admin@shopease.com / Admin@123</p>
      <p class="text-center small mt-2"><a href="<?= BASE_URL ?>index.php">&larr; Back to store</a></p>
    </div>
  </div>
</div>
</body>
</html>
