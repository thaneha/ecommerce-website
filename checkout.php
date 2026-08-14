<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$pageTitle = 'Checkout';
$userId = current_user_id();

$items = get_cart_items($pdo, $userId);
if (!$items) {
    set_flash('error', 'Your cart is empty.');
    redirect(BASE_URL . 'cart.php');
}

$subtotal = calculate_cart_totals($items);
$couponResult = null;
if (!empty($_SESSION['coupon'])) {
    $couponResult = apply_coupon($pdo, $_SESSION['coupon'], $subtotal);
}
$discount = ($couponResult && $couponResult['valid']) ? $couponResult['discount'] : 0;
$shipping = ($subtotal < FREE_SHIPPING_THRESHOLD) ? SHIPPING_FEE : 0;
$total = max(0, $subtotal - $discount) + $shipping;

$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

include __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="fw-bold mb-4"><i class="bi bi-bag-check"></i> Checkout</h3>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="bg-white border rounded-3 p-4 mb-4">
        <h5 class="fw-bold mb-3">1. Shipping Address</h5>
        <?php if ($addresses): ?>
          <?php foreach ($addresses as $i => $addr): ?>
          <div class="form-check border rounded-3 p-3 mb-2">
            <input class="form-check-input" type="radio" name="address_choice" id="addr<?= $addr['id'] ?>" value="<?= $addr['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
            <label class="form-check-label w-100" for="addr<?= $addr['id'] ?>">
              <strong><?= e($addr['full_name']) ?></strong> (<?= e($addr['phone']) ?>)<br>
              <span class="text-muted small"><?= e($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . e($addr['address_line2']) : '' ?>, <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <?= e($addr['pincode']) ?></span>
            </label>
          </div>
          <?php endforeach; ?>
          <a href="profile.php#tab-address" class="small">+ Add a new address</a>
        <?php else: ?>
          <p class="text-muted">You have no saved addresses. Please add one in your profile before checking out.</p>
          <a href="profile.php" class="btn btn-outline-primary btn-sm">Add Address</a>
        <?php endif; ?>
      </div>

      <div class="bg-white border rounded-3 p-4">
        <h5 class="fw-bold mb-3">2. Payment Method</h5>
        <div class="form-check mb-2">
          <input class="form-check-input" type="radio" name="payment_method" id="payUpiDemo" value="upi_demo" checked>
          <label class="form-check-label" for="payUpiDemo"><i class="bi bi-qr-code"></i> Pay via UPI <span class="badge bg-info text-dark">DEMO GATEWAY</span>
            <div class="text-muted small">Simulated UPI checkout — no bank account or gateway signup needed.</div>
          </label>
        </div>
        <!--
        <div class="form-check mb-2">
          <input class="form-check-input" type="radio" name="payment_method" id="payRazorpay" value="razorpay">
          <label class="form-check-label" for="payRazorpay"><i class="bi bi-credit-card"></i> Pay Online (Razorpay - Cards / UPI / Netbanking) <span class="badge bg-secondary">TEST MODE</span>
            <div class="text-muted small">Requires your own Razorpay test API keys in config/config.php.</div>
          </label>
        </div>
        -->
        <div class="form-check">
          <input class="form-check-input" type="radio" name="payment_method" id="payCOD" value="cod">
          <label class="form-check-label" for="payCOD"><i class="bi bi-cash"></i> Cash on Delivery</label>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="bg-white border rounded-3 p-4">
        <h5 class="fw-bold mb-3">Order Summary</h5>
        <?php foreach ($items as $item): $price = $item['discount_price'] ?: $item['price']; ?>
          <div class="d-flex justify-content-between small mb-2">
            <span><?= e($item['name']) ?> &times; <?= $item['quantity'] ?></span>
            <span><?= format_price($price * $item['quantity']) ?></span>
          </div>
        <?php endforeach; ?>
        <hr>
        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span><?= format_price($subtotal) ?></span></div>
        <?php if ($discount > 0): ?><div class="d-flex justify-content-between mb-2 text-success"><span>Discount (<?= e($_SESSION['coupon']) ?>)</span><span>-<?= format_price($discount) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between mb-2"><span>Shipping</span><span><?= $shipping > 0 ? format_price($shipping) : 'FREE' ?></span></div>
        <hr>
        <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span id="grandTotal"><?= format_price($total) ?></span></div>

        <button id="placeOrderBtn" class="btn btn-primary w-100 btn-lg" <?= !$addresses ? 'disabled' : '' ?>>
          Place Order <i class="bi bi-arrow-right"></i>
        </button>
        <div id="checkoutMsg" class="text-danger small mt-2"></div>
      </div>
    </div>
  </div>
</div>

<!-- Mock UPI Payment Modal (demo gateway, no external signup/KYC needed) -->
<div class="modal fade" id="upiDemoModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-sm">
    <div class="modal-content text-center">
      <div class="modal-header">
        <h6 class="modal-title"><i class="bi bi-qr-code"></i> UPI Payment (Demo)</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" id="upiCloseBtn"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-2">Scan with any UPI app to simulate payment</p>
        <svg width="180" height="180" viewBox="0 0 180 180" class="border rounded mb-3" style="background:#fff;">
          <!-- decorative fake QR pattern (not a real payment QR) -->
          <g fill="#1c2331">
            <?php for ($i = 0; $i < 12; $i++): for ($j = 0; $j < 12; $j++): if (($i + $j * 3) % 4 === 0): ?>
              <rect x="<?= $i * 14 + 6 ?>" y="<?= $j * 14 + 6 ?>" width="10" height="10"/>
            <?php endif; endfor; endfor; ?>
          </g>
          <rect x="6" y="6" width="30" height="30" fill="none" stroke="#1c2331" stroke-width="4"/>
          <rect x="144" y="6" width="30" height="30" fill="none" stroke="#1c2331" stroke-width="4"/>
          <rect x="6" y="144" width="30" height="30" fill="none" stroke="#1c2331" stroke-width="4"/>
        </svg>
        <div class="small text-muted mb-1">Payable to</div>
        <div class="fw-bold mb-1">shopease@demoupi</div>
        <div class="fs-5 fw-bold mb-3" id="upiAmount">₹0.00</div>
        <button class="btn btn-success w-100 mb-2" id="upiSimulateSuccess"><i class="bi bi-check-circle"></i> Simulate Successful Payment</button>
        <button class="btn btn-outline-danger w-100 btn-sm" id="upiSimulateFailure">Simulate Failed Payment</button>
        <div id="upiModalMsg" class="small text-danger mt-2"></div>
      </div>
    </div>
  </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
let currentOrderId = null, currentOrderNumber = null;

document.getElementById('upiSimulateSuccess')?.addEventListener('click', () => submitMockPayment('success'));
document.getElementById('upiSimulateFailure')?.addEventListener('click', () => submitMockPayment('failure'));

function submitMockPayment(result) {
  const msgEl = document.getElementById('upiModalMsg');
  msgEl.innerText = 'Processing...';
  fetch(BASE_URL + 'mock-payment-confirm.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `order_id=${currentOrderId}&result=${result}&csrf_token=<?= csrf_token() ?>`
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      window.location.href = BASE_URL + 'order-success.php?order=' + currentOrderNumber;
    } else {
      msgEl.innerText = res.message || 'Payment failed.';
      setTimeout(() => {
        window.location.href = BASE_URL + 'order-details.php?order=' + currentOrderNumber + '&payment=failed';
      }, 1200);
    }
  });
}

document.getElementById('placeOrderBtn')?.addEventListener('click', function () {
  const addressEl = document.querySelector('input[name="address_choice"]:checked');
  const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
  const msgEl = document.getElementById('checkoutMsg');
  if (!addressEl) { msgEl.innerText = 'Please select a shipping address.'; return; }

  this.disabled = true;
  this.innerText = 'Processing...';

  fetch(BASE_URL + 'place-order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `address_id=${addressEl.value}&payment_method=${paymentMethod}&csrf_token=<?= csrf_token() ?>`
  })
  .then(r => r.json())
  .then(data => {
    if (!data.success) {
      msgEl.innerText = data.message || 'Something went wrong.';
      document.getElementById('placeOrderBtn').disabled = false;
      document.getElementById('placeOrderBtn').innerText = 'Place Order';
      return;
    }

    if (paymentMethod === 'cod') {
      window.location.href = BASE_URL + 'order-success.php?order=' + data.order_number;
      return;
    }

    if (paymentMethod === 'upi_demo') {
      currentOrderId = data.order_id;
      currentOrderNumber = data.order_number;
      document.getElementById('upiAmount').innerText = '₹' + Number(data.amount).toFixed(2);
      document.getElementById('placeOrderBtn').disabled = false;
      document.getElementById('placeOrderBtn').innerText = 'Place Order';
      const modal = new bootstrap.Modal(document.getElementById('upiDemoModal'));
      modal.show();
      return;
    }

    // Razorpay checkout (test mode)
    const options = {
      key: '<?= RAZORPAY_KEY_ID ?>',
      amount: data.amount, // in paise
      currency: 'INR',
      name: '<?= SITE_NAME ?>',
      description: 'Order #' + data.order_number,
      order_id: data.razorpay_order_id,
      handler: function (response) {
        fetch(BASE_URL + 'payment-callback.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `order_id=${data.order_id}` +
                `&razorpay_payment_id=${response.razorpay_payment_id}` +
                `&razorpay_order_id=${response.razorpay_order_id}` +
                `&razorpay_signature=${response.razorpay_signature}` +
                `&csrf_token=<?= csrf_token() ?>`
        })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            window.location.href = BASE_URL + 'order-success.php?order=' + data.order_number;
          } else {
            window.location.href = BASE_URL + 'order-details.php?order=' + data.order_number + '&payment=failed';
          }
        });
      },
      prefill: { name: '<?= e($user['name']) ?>', email: '<?= e($user['email']) ?>', contact: '<?= e($user['phone']) ?>' },
      theme: { color: '#ff6b35' },
      modal: {
        ondismiss: function () {
          document.getElementById('placeOrderBtn').disabled = false;
          document.getElementById('placeOrderBtn').innerText = 'Place Order';
        }
      }
    };
    const rzp = new Razorpay(options);
    rzp.open();
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
