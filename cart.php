<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'Shopping Cart';

$items = get_cart_items($pdo, current_user_id());
$subtotal = calculate_cart_totals($items);

$couponResult = null;
if (isset($_SESSION['coupon']) && $subtotal > 0) {
    $couponResult = apply_coupon($pdo, $_SESSION['coupon'], $subtotal);
    if (!$couponResult['valid']) unset($_SESSION['coupon']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['coupon_code'])) {
    $code = clean($_POST['coupon_code']);
    $result = apply_coupon($pdo, $code, $subtotal);
    if ($result['valid']) {
        $_SESSION['coupon'] = $result['code'];
        set_flash('success', $result['message']);
    } else {
        set_flash('error', $result['message']);
    }
    redirect(BASE_URL . 'cart.php');
}
if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['coupon']);
    redirect(BASE_URL . 'cart.php');
}

$discount = $couponResult['discount'] ?? 0;
$shipping = ($subtotal > 0 && $subtotal < FREE_SHIPPING_THRESHOLD) ? SHIPPING_FEE : 0;
$total = max(0, $subtotal - $discount) + $shipping;

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="fw-bold mb-4"><i class="bi bi-cart3"></i> Shopping Cart</h3>

  <?php if (!$items): ?>
    <div class="text-center py-5">
      <i class="bi bi-cart-x fs-1 text-muted"></i>
      <p class="text-muted mt-2">Your cart is empty.</p>
      <a href="products.php" class="btn btn-primary">Continue Shopping</a>
    </div>
  <?php else: ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="bg-white border rounded-3">
        <?php foreach ($items as $item):
          $price = $item['discount_price'] ?: $item['price']; ?>
        <div class="d-flex align-items-center p-3 border-bottom flex-wrap gap-3">
          <img src="<?= product_image_url($item['image']) ?>" style="width:80px;height:80px;object-fit:contain;" class="border rounded">
          <div class="flex-grow-1">
            <a href="product-details.php?slug=<?= e($item['slug']) ?>" class="text-dark text-decoration-none fw-semibold"><?= e($item['name']) ?></a>
            <div class="text-muted small"><?= format_price($price) ?> each</div>
            <?php if ($item['stock'] < 5): ?><div class="text-danger small">Only <?= $item['stock'] ?> left in stock</div><?php endif; ?>
          </div>
          <div class="qty-box input-group input-group-sm">
            <button class="btn btn-outline-secondary qty-dec" type="button">-</button>
            <input type="number" class="form-control text-center cart-qty-input" data-cart-id="<?= $item['cart_id'] ?>" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>">
            <button class="btn btn-outline-secondary qty-inc" type="button">+</button>
          </div>
          <div class="fw-bold" style="min-width:90px; text-align:right;"><?= format_price($price * $item['quantity']) ?></div>
          <button class="btn btn-sm btn-outline-danger btn-remove-cart" data-cart-id="<?= $item['cart_id'] ?>"><i class="bi bi-trash"></i></button>
        </div>
        <?php endforeach; ?>
      </div>
      <a href="products.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Continue Shopping</a>
    </div>

    <div class="col-lg-4">
      <div class="bg-white border rounded-3 p-4">
        <h5 class="fw-bold mb-3">Order Summary</h5>

        <form method="post" class="mb-3">
          <?php if (!empty($_SESSION['coupon'])): ?>
            <div class="alert alert-success py-2 d-flex justify-content-between align-items-center">
              <span><i class="bi bi-tags"></i> <?= e($_SESSION['coupon']) ?> applied</span>
              <a href="?remove_coupon=1" class="text-danger small">Remove</a>
            </div>
          <?php else: ?>
            <div class="input-group input-group-sm">
              <input type="text" name="coupon_code" class="form-control" placeholder="Enter coupon code">
              <button class="btn btn-outline-primary" type="submit">Apply</button>
            </div>
            <div class="small text-muted mt-1">Try: WELCOME10 or FLAT200</div>
          <?php endif; ?>
        </form>

        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span><?= format_price($subtotal) ?></span></div>
        <?php if ($discount > 0): ?><div class="d-flex justify-content-between mb-2 text-success"><span>Discount</span><span>-<?= format_price($discount) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between mb-2"><span>Shipping</span><span><?= $shipping > 0 ? format_price($shipping) : 'FREE' ?></span></div>
        <hr>
        <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span><?= format_price($total) ?></span></div>

        <a href="checkout.php" class="btn btn-primary w-100">Proceed to Checkout <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
