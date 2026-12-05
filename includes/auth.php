<?php
// Start sessions before output. HttpOnly + SameSite reduce common cookie risks.
// Use HTTPS and secure=true when deploying outside local XAMPP.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/** Accept standard Gmail addresses only (6–30 character Gmail username). */
function is_valid_gmail_address($email) {
    $email = strtolower(trim((string)$email));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $parts = explode('@', $email);
    if (count($parts) !== 2 || $parts[1] !== 'gmail.com') {
        return false;
    }
    $local = $parts[0];
    // Gmail usernames use letters, digits and dots; no leading/trailing or consecutive dots.
    return (bool)preg_match('/^[a-z0-9](?:[a-z0-9.]{4,28})[a-z0-9]$/', $local)
        && strpos($local, '..') === false;
}

/** Require at least 8 characters, uppercase, lowercase, digit and special character. */
function is_strong_password($password) {
    $password = (string)$password;
    return strlen($password) >= 8
        && strlen($password) <= 72
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[^A-Za-z0-9]/', $password);
}

function current_user() {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}
function require_login() {
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf() {
    $submitted = (string)($_POST['csrf_token'] ?? '');
    if ($submitted === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        exit('Security check failed. Refresh the page and try again.');
    }
}
