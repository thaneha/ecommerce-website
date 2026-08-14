<?php
/**
 * Generates simple, distinct placeholder product images (with product name
 * and price-free label text) so the storefront doesn't look empty out of
 * the box. Run this once from CLI or browser after import:
 *   php database/generate_placeholder_images.php
 * Safe to re-run; it overwrites existing files with the same names.
 */
require_once __DIR__ . '/../config/config.php';

$products = [
    'headphones.jpg'  => ['Wireless Headphones', '#2c3e70'],
    'smartwatch.jpg'  => ['Smartwatch Pro', '#1e5f74'],
    'powerbank.jpg'   => ['Power Bank 65W', '#0d5c63'],
    'shirt.jpg'        => ['Cotton Shirt', '#7d4f50'],
    'shoes.jpg'        => ['Running Shoes', '#4a4e69'],
    'wallet.jpg'       => ['Leather Wallet', '#5c3d2e'],
    'cookware.jpg'     => ['Cookware Set', '#8a5a44'],
    'lamp.jpg'         => ['LED Table Lamp', '#3f612d'],
    'book1.jpg'        => ['Clean Code Book', '#43436b'],
    'yogamat.jpg'      => ['Yoga Mat', '#2f6690'],
    'dumbbell.jpg'     => ['Dumbbell Set', '#43302b'],
    'serum.jpg'        => ['Vitamin C Serum', '#6a4c93'],
];

$categories = [
    'electronics.jpg'     => ['Electronics', '#264653'],
    'fashion.jpg'          => ['Fashion', '#7d4f50'],
    'home-kitchen.jpg'     => ['Home & Kitchen', '#2a9d8f'],
    'books.jpg'             => ['Books', '#43436b'],
    'sports.jpg'            => ['Sports & Fitness', '#2f6690'],
    'beauty.jpg'            => ['Beauty & Personal Care', '#6a4c93'],
];

function make_image($path, $label, $hex) {
    $w = 600; $h = 600;
    $img = imagecreatetruecolor($w, $h);

    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    $bg = imagecolorallocate($img, $r, $g, $b);
    imagefill($img, 0, 0, $bg);

    // subtle lighter overlay circle for visual interest
    $light = imagecolorallocatealpha($img, 255, 255, 255, 100);
    imagefilledellipse($img, $w / 2, $h / 2 - 40, 420, 420, $light);

    // wrap the label text across multiple lines, centered
    $white = imagecolorallocate($img, 255, 255, 255);
    $fontSize = 5; // built-in GD font (1-5)
    $words = explode(' ', $label);
    $lines = []; $line = '';
    foreach ($words as $word) {
        $test = trim($line . ' ' . $word);
        if (imagefontwidth($fontSize) * strlen($test) > $w - 80) {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $test;
        }
    }
    $lines[] = $line;

    $lineHeight = imagefontheight($fontSize) + 10;
    $startY = ($h / 2) - (count($lines) * $lineHeight / 2);
    foreach ($lines as $i => $l) {
        $textWidth = imagefontwidth($fontSize) * strlen($l);
        $x = ($w - $textWidth) / 2;
        imagestring($img, $fontSize, (int)$x, (int)($startY + $i * $lineHeight), $l, $white);
    }

    imagejpeg($img, $path, 88);
}

$count = 0;
foreach ($products as $file => [$label, $hex]) {
    make_image(UPLOAD_PATH . $file, $label, $hex);
    $count++;
}
foreach ($categories as $file => [$label, $hex]) {
    make_image(UPLOAD_PATH . $file, $label, $hex);
    $count++;
}

echo "Generated $count placeholder images in " . UPLOAD_PATH . "\n";
echo "Refresh your storefront - product images should now display.\n";
