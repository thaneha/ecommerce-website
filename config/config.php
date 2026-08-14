<?php
/**
 * Global site configuration
 */

// Base URL of the project - update if your XAMPP folder name differs
define('BASE_URL', 'http://localhost/ecommerce/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_URL . 'uploads/products/');
define('ASSET_URL', BASE_URL . 'assets/');

define('SITE_NAME', 'ShopEase');
define('SITE_CURRENCY_SYMBOL', '₹');
define('SHIPPING_FEE', 49.00);
define('FREE_SHIPPING_THRESHOLD', 999.00);

// ---------------------------------------------------------------
// Razorpay TEST MODE credentials
// Sign up at https://dashboard.razorpay.com/ -> Settings -> API Keys
// Replace with your own TEST key id / secret before going live.
// ---------------------------------------------------------------
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'YOUR_TEST_KEY_SECRET');

// Error reporting - disable display_errors in production!
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Kolkata');
