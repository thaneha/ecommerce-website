/**
 * Main front-end JS: handles AJAX add-to-cart, wishlist toggle,
 * quantity steppers, and small UX helpers. No page reloads needed.
 */

const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '/ecommerce/';

function showToast(message, type = 'success') {
  let holder = document.getElementById('toastHolder');
  if (!holder) {
    holder = document.createElement('div');
    holder.id = 'toastHolder';
    holder.style.position = 'fixed';
    holder.style.top = '90px';
    holder.style.right = '20px';
    holder.style.zIndex = 2000;
    document.body.appendChild(holder);
  }
  const div = document.createElement('div');
  div.className = `alert alert-${type === 'success' ? 'success' : 'danger'} shadow`;
  div.style.minWidth = '220px';
  div.innerText = message;
  holder.appendChild(div);
  setTimeout(() => div.remove(), 2500);
}

function updateBadge(selector, count) {
  const el = document.querySelector(selector);
  if (!el) return;
  if (count > 0) {
    el.style.display = 'inline-block';
    el.innerText = count;
  } else {
    el.style.display = 'none';
  }
}

// ---- Add to cart (AJAX) ----
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-add-cart');
  if (!btn) return;
  e.preventDefault();
  const productId = btn.dataset.productId;
  const qtyInput = document.querySelector(`#qty-${productId}`);
  const qty = qtyInput ? qtyInput.value : 1;

  fetch(BASE_URL + 'cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=add&product_id=${productId}&quantity=${qty}`
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast('Added to cart!');
        document.querySelectorAll('.cart-count-badge').forEach(b => {
          b.style.display = 'inline-block';
          b.innerText = data.cart_count;
        });
      } else {
        showToast(data.message || 'Please login first.', 'error');
        if (data.redirect) window.location.href = data.redirect;
      }
    });
});

// ---- Toggle wishlist (AJAX) ----
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-wishlist');
  if (!btn) return;
  e.preventDefault();
  const productId = btn.dataset.productId;

  fetch(BASE_URL + 'wishlist-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `product_id=${productId}`
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        btn.classList.toggle('active', data.status === 'added');
        showToast(data.status === 'added' ? 'Added to wishlist' : 'Removed from wishlist');
        document.querySelectorAll('.wishlist-count-badge').forEach(b => {
          b.style.display = data.wishlist_count > 0 ? 'inline-block' : 'none';
          b.innerText = data.wishlist_count;
        });
      } else {
        showToast(data.message || 'Please login first.', 'error');
        if (data.redirect) window.location.href = data.redirect;
      }
    });
});

// ---- Quantity steppers (product page / cart page) ----
document.addEventListener('click', function (e) {
  const inc = e.target.closest('.qty-inc');
  const dec = e.target.closest('.qty-dec');
  if (!inc && !dec) return;
  const wrap = (inc || dec).closest('.qty-box');
  const input = wrap.querySelector('input[type="number"]');
  let val = parseInt(input.value || '1', 10);
  const max = parseInt(input.max || '99', 10);
  if (inc) val = Math.min(max, val + 1);
  if (dec) val = Math.max(1, val - 1);
  input.value = val;
  input.dispatchEvent(new Event('change'));
});

// ---- Cart page: update quantity via AJAX ----
document.addEventListener('change', function (e) {
  if (!e.target.matches('.cart-qty-input')) return;
  const cartId = e.target.dataset.cartId;
  const qty = e.target.value;
  fetch(BASE_URL + 'cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=update&cart_id=${cartId}&quantity=${qty}`
  })
    .then(r => r.json())
    .then(data => { if (data.success) location.reload(); });
});

// ---- Cart page: remove item ----
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-remove-cart');
  if (!btn) return;
  e.preventDefault();
  fetch(BASE_URL + 'cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=remove&cart_id=${btn.dataset.cartId}`
  })
    .then(r => r.json())
    .then(data => { if (data.success) location.reload(); });
});
