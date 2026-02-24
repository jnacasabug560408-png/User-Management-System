<?php

session_start();
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isUser() {
    return isLoggedIn() && $_SESSION['role'] === 'user';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: profile.php");
        $_SESSION['error'] = "Access denied. Admin access required.";
        exit();
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

function getCurrentUserName() {
    if (!isLoggedIn()) {
        return '';
    }
    $firstname = $_SESSION['firstname'] ?? '';
    $lastname = $_SESSION['lastname'] ?? '';
    return trim("$firstname $lastname");
}

function canAccessUserData($user_id) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin can access anyone's data
    if (isAdmin()) {
        return true;
    }
    
    // User can only access their own data
    return (int)$user_id === (int)getCurrentUserId();
}

function setFlash($key, $message) {
    $_SESSION['flash'][$key] = $message;
}

function getFlash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}
?>
