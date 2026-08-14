<?php
/**
 * Authentication helpers.
 * Requires functions.php (session) and database.php ($pdo) to be loaded first.
 */

/** Is any user logged in? */
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

/** Is the logged-in user an admin? */
function is_admin() {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

/** Get current logged-in user's ID */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/** Force login for customer-only pages */
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please login to continue.');
        redirect(BASE_URL . 'login.php');
    }
}

/** Force admin login for admin panel pages */
function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Admin login required.');
        redirect(ADMIN_URL . 'login.php');
    }
}

/** Log a user in: sets session variables (called after password_verify) */
function login_user(array $user) {
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

/** Log out current user */
function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
