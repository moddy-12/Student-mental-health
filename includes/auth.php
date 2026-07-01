<?php
/*
 * Authentication Helper Functions
 * Password requirements: 8+ chars, uppercase, lowercase, number, special char
 */

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    // Check session timeout (30 minutes)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
    $_SESSION['login_time'] = time(); // Reset timeout
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: index.php');
        exit;
    }
}

function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) $errors[] = "At least 8 characters required.";
    if (!preg_match('/[A-Z]/', $password)) $errors[] = "One uppercase letter required.";
    if (!preg_match('/[a-z]/', $password)) $errors[] = "One lowercase letter required.";
    if (!preg_match('/[0-9]/', $password)) $errors[] = "One number required.";
    if (!preg_match('/[!@#$%^&*]/', $password)) $errors[] = "One special character (!@#$%^&*) required.";
    return $errors;
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
