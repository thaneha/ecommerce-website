<?php
/**
 * Product card partial.
 * Expects: $p (associative array - product row, optionally with avg_rating/review_count)
 *          $wishlistIds (array of product IDs already in the user's wishlist) - optional
 */
$wishlistIds = $wishlistIds ?? [];
$hasDiscount = !empty($p['discount_price']) && $p['discount_price'] < $p['price'];
$displayPrice = $hasDiscount ? $p['discount_price'] : $p['price'];
$discountPercent = $hasDiscount ? round((($p['price'] - $p['discount_price']) / $p['price']) * 100) : 0;
$inWishlist = in_array($p['id'], $wishlistIds);
?>
<div class="col-6 col-md-4 col-lg-3">
  <div class="product-card position-relative">
    <div class="product-img-wrap">
      <?php if ($hasDiscount): ?><span class="badge-discount"><?= $discountPercent ?>% OFF</span><?php endif; ?>
      <button class="wishlist-btn btn-wishlist <?= $inWishlist ? 'active' : '' ?>" data-product-id="<?= $p['id'] ?>" title="Add to wishlist">
        <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
      </button>
      <a href="<?= BASE_URL ?>product-details.php?slug=<?= e($p['slug']) ?>">
        <img src="<?= product_image_url($p['image']) ?>" alt="<?= e($p['name']) ?>">
      </a>
    </div>
    <div class="p-3">
      <div class="text-muted small mb-1"><?= e($p['category_name'] ?? '') ?></div>
      <h6 class="mb-1"><a href="<?= BASE_URL ?>product-details.php?slug=<?= e($p['slug']) ?>" class="text-dark text-decoration-none"><?= e($p['name']) ?></a></h6>
      <?php if (!empty($p['avg_rating'])): ?>
        <div class="rating-stars mb-1"><?= render_stars($p['avg_rating']) ?> <span class="text-muted small">(<?= $p['review_count'] ?>)</span></div>
      <?php endif; ?>
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="price-new"><?= format_price($displayPrice) ?></span>
        <?php if ($hasDiscount): ?><span class="price-old"><?= format_price($p['price']) ?></span><?php endif; ?>
      </div>
      <button class="btn btn-primary btn-sm w-100 btn-add-cart" data-product-id="<?= $p['id'] ?>" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>
        <i class="bi bi-cart-plus"></i> <?= $p['stock'] < 1 ? 'Out of Stock' : 'Add to Cart' ?>
      </button>
    </div>
  </div>
</div>
