<?php
/**
 * Common helper functions shared by the whole application.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie settings
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Escape output to prevent XSS */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/** Sanitize a text input */
function clean($string) {
    return trim(strip_tags($string ?? ''));
}

/** Redirect helper */
function redirect($path) {
    header('Location: ' . $path);
    exit;
}

/** Generate & store a CSRF token */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verify a submitted CSRF token */
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/** Output a hidden CSRF field for forms */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/** Flash message: set */
function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

/** Flash message: get + clear */
function get_flash($type) {
    if (!empty($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

/** Format price with currency symbol */
function format_price($amount) {
    return SITE_CURRENCY_SYMBOL . number_format((float)$amount, 2);
}

/** Create a URL-friendly slug */
function make_slug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

/** Generate a unique order number */
function generate_order_number() {
    return 'ORD' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

/** Get product image URL, falling back to a placeholder */
function product_image_url($image) {
    if (!empty($image) && file_exists(UPLOAD_PATH . $image)) {
        return UPLOAD_URL . $image;
    }
    return ASSET_URL . 'img/no-image.svg';
}

/** Pagination helper: returns [offset, limit, current page] */
function paginate($page, $perPage = 12) {
    $page = max(1, (int)$page);
    $offset = ($page - 1) * $perPage;
    return [$offset, $perPage, $page];
}

/** Simple star rating renderer (returns HTML) */
function render_stars($rating) {
    $rating = round($rating * 2) / 2; // nearest 0.5
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="bi bi-star-fill text-warning"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="bi bi-star-half text-warning"></i>';
        } else {
            $html .= '<i class="bi bi-star text-warning"></i>';
        }
    }
    return $html;
}

/** Human-friendly label for a payment_method DB value */
function payment_method_label($method) {
    return match ($method) {
        'upi_demo' => 'UPI (Demo)',
        'razorpay' => 'Razorpay',
        'cod'      => 'Cash on Delivery',
        default    => strtoupper($method),
    };
}

/** JSON response helper for AJAX endpoints */
function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
