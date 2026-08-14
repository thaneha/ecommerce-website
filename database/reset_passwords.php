<?php
/**
 * Run this ONCE after importing schema.sql to set correct bcrypt hashes
 * for the seeded demo accounts (hashes are machine-specific to PHP's
 * password_hash salt, so we generate them fresh here).
 *
 * Usage (from XAMPP):
 *   http://localhost/ecommerce/database/reset_passwords.php
 * or via CLI:
 *   php reset_passwords.php
 *
 * Demo logins after running:
 *   Admin:    admin@shopease.com    / Admin@123
 *   Customer: john@example.com     / Customer@123
 */
require_once __DIR__ . '/../config/database.php';

$admin_hash    = password_hash('Admin@123', PASSWORD_BCRYPT);
$customer_hash = password_hash('Customer@123', PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->execute([$admin_hash, 'admin@shopease.com']);
$stmt->execute([$customer_hash, 'john@example.com']);

echo "Passwords reset successfully.\n";
echo "Admin login: admin@shopease.com / Admin@123\n";
echo "Customer login: john@example.com / Customer@123\n";
