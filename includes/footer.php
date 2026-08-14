<footer class="footer bg-dark text-light pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h4 class="fw-bold mb-3">Shop<span class="text-primary">Ease</span></h4>
        <p class="text-secondary">Your one-stop online shop for electronics, fashion, home essentials and more — quality products, great prices, fast delivery.</p>
      </div>
      <div class="col-md-2">
        <h6 class="fw-bold mb-3">Shop</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>products.php">All Products</a></li>
          <li><a href="<?= BASE_URL ?>cart.php">Cart</a></li>
          <li><a href="<?= BASE_URL ?>wishlist.php">Wishlist</a></li>
        </ul>
      </div>
      <div class="col-md-2">
        <h6 class="fw-bold mb-3">Account</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>login.php">Login</a></li>
          <li><a href="<?= BASE_URL ?>register.php">Register</a></li>
          <li><a href="<?= BASE_URL ?>orders.php">Track Order</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold mb-3">Payments</h6>
        <p class="text-secondary small">Secure checkout powered by Razorpay (Test Mode). Cards, UPI, Netbanking &amp; Wallets supported.</p>
      </div>
    </div>
    <hr class="border-secondary">
    <p class="text-center text-secondary small mb-0">&copy; <?= date('Y') ?> ShopEase. Built for demo purposes with PHP, MySQL &amp; Bootstrap.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= ASSET_URL ?>js/main.js"></script>
</body>
</html>
