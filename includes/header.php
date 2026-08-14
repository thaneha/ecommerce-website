<?php
/**
 * Shared page header + navbar.
 * Expects $pdo, functions.php and auth.php to already be loaded by the calling page.
 */
$cartCount = is_logged_in() ? get_cart_count($pdo, current_user_id()) : 0;
$wishCount = is_logged_in() ? get_wishlist_count($pdo, current_user_id()) : 0;

// Categories for nav dropdown
$navCategories = $pdo->query("SELECT id, name, slug FROM categories WHERE status='active' ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="base-url" content="<?= BASE_URL ?>">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= ASSET_URL ?>css/style.css" rel="stylesheet">
</head>
<body>

<!-- Top utility bar -->
<div class="top-bar d-none d-md-block">
  <div class="container d-flex justify-content-between">
    <span><i class="bi bi-truck"></i> Free shipping on orders above <?= format_price(FREE_SHIPPING_THRESHOLD) ?></span>
    <span><i class="bi bi-shield-check"></i> 100% Secure Payments (Razorpay Test Mode)</span>
  </div>
</div>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold fs-3 text-primary" href="<?= BASE_URL ?>index.php">Shop<span class="text-dark">Ease</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php">Home</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="<?= BASE_URL ?>products.php" data-bs-toggle="dropdown">Categories</a>
          <ul class="dropdown-menu">
            <?php foreach ($navCategories as $cat): ?>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>products.php?category=<?= $cat['id'] ?>"><?= e($cat['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>products.php">Shop</a></li>
        <?php if (is_logged_in()): ?>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>orders.php">My Orders</a></li>
        <?php endif; ?>
      </ul>

      <form class="d-flex flex-grow-1 mx-lg-4 my-2 my-lg-0" role="search" action="<?= BASE_URL ?>products.php" method="get">
        <input class="form-control" type="search" name="q" placeholder="Search for products..." value="<?= e($_GET['q'] ?? '') ?>">
        <button class="btn btn-primary ms-2" type="submit"><i class="bi bi-search"></i></button>
      </form>

      <ul class="navbar-nav align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= BASE_URL ?>wishlist.php" title="Wishlist">
            <i class="bi bi-heart fs-5"></i>
            <?php if ($wishCount): ?><span class="badge bg-danger rounded-pill badge-cart"><?= $wishCount ?></span><?php endif; ?>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= BASE_URL ?>cart.php" title="Cart">
            <i class="bi bi-cart3 fs-5"></i>
            <?php if ($cartCount): ?><span class="badge bg-danger rounded-pill badge-cart"><?= $cartCount ?></span><?php endif; ?>
          </a>
        </li>
        <?php if (is_logged_in()): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-person-circle fs-5"></i> <?= e(explode(' ', $_SESSION['user_name'])[0]) ?></a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php">My Profile</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>orders.php">My Orders</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>wishlist.php">Wishlist</a></li>
            <?php if (is_admin()): ?><li><a class="dropdown-item" href="<?= ADMIN_URL ?>index.php">Admin Panel</a></li><?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php">Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
        <li class="nav-item"><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>login.php">Login / Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php if ($msg = get_flash('success')): ?>
  <div class="container mt-3"><div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
<?php endif; ?>
<?php if ($msg = get_flash('error')): ?>
  <div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
<?php endif; ?>
