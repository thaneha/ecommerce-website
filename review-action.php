<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Please login to submit a review.']);
}
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    json_response(['success' => false, 'message' => 'Invalid request, please refresh and try again.']);
}

$userId    = current_user_id();
$productId = (int)($_POST['product_id'] ?? 0);
$rating    = (int)($_POST['rating'] ?? 0);
$comment   = clean($_POST['comment'] ?? '');

if ($productId < 1 || $rating < 1 || $rating > 5 || $comment === '') {
    json_response(['success' => false, 'message' => 'Please provide a rating and comment.']);
}

// one review per user per product
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
if ($stmt->fetch()) {
    json_response(['success' => false, 'message' => 'You have already reviewed this product.']);
}

$stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
$stmt->execute([$productId, $userId, $rating, $comment]);

json_response(['success' => true, 'message' => 'Thank you for your review!']);
