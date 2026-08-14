<?php
/**
 * Admin layout header. Expects require_admin() to already have been called,
 * and $pageTitle to be set by the calling page.
 */
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - Admin' : 'Admin Panel' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= ASSET_URL ?>css/admin.css" rel="stylesheet">
</head>
<body>
<div class="admin-wrapper d-flex">
  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div class="sidebar-brand">Shop<span class="text-primary">Ease</span> <span class="small d-block text-secondary">Admin Panel</span></div>
    <ul class="nav flex-column">
      <?php
      $links = [
        'index.php' => ['bi-speedometer2', 'Dashboard'],
        'products.php' => ['bi-box-seam', 'Products'],
        'categories.php' => ['bi-tags', 'Categories'],
        'orders.php' => ['bi-receipt', 'Orders'],
        'users.php' => ['bi-people', 'Users'],
        'coupons.php' => ['bi-percent', 'Coupons'],
        'reviews.php' => ['bi-star', 'Reviews'],
        'reports.php' => ['bi-graph-up', 'Sales Reports'],
      ];
      foreach ($links as $href => [$icon, $label]):
      ?>
      <li class="nav-item">
        <a class="nav-link <?= $currentPage === $href ? 'active' : '' ?>" href="<?= $href ?>">
          <i class="bi <?= $icon ?>"></i> <?= $label ?>
        </a>
      </li>
      <?php endforeach; ?>
      <li class="nav-item mt-3">
        <a class="nav-link" href="<?= BASE_URL ?>index.php" target="_blank"><i class="bi bi-shop"></i> View Store</a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </li>
    </ul>
  </aside>

  <!-- Main content -->
  <main class="admin-content flex-grow-1">
    <nav class="admin-topbar d-flex justify-content-between align-items-center">
      <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="document.querySelector('.admin-sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
      <h5 class="mb-0"><?= e($pageTitle ?? 'Dashboard') ?></h5>
      <span class="text-muted small"><i class="bi bi-person-circle"></i> <?= e($_SESSION['user_name'] ?? '') ?></span>
    </nav>
    <div class="p-4">
      <?php if ($msg = get_flash('success')): ?><div class="alert alert-success alert-dismissible fade show"><?= e($msg) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
      <?php if ($msg = get_flash('error')): ?><div class="alert alert-danger alert-dismissible fade show"><?= e($msg) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
