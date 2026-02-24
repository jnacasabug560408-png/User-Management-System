<?php
session_start();
require_once '../components/pdo.php';
require_once '../components/auth.php';

// Check if admin
requireAdmin();

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    $_SESSION['flash']['error'] = "Invalid user ID.";
    header("Location: admin_users.php");
    exit();
}

// Fetch user to verify it exists
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['flash']['error'] = "User not found.";
        header("Location: admin_users.php");
        exit();
    }
} catch (Exception $e) {
    $_SESSION['flash']['error'] = "Error fetching user: " . $e->getMessage();
    header("Location: admin_users.php");
    exit();
}

// Check if trying to delete self
if ($user_id === (int)$_SESSION['user_id']) {
    $_SESSION['flash']['error'] = "You cannot delete your own account.";
    header("Location: admin_users.php");
    exit();
}

// Delete user
try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    
    $_SESSION['flash']['success'] = "User deleted successfully!";
    header("Location: admin_users.php");
    exit();
} catch (Exception $e) {
    $_SESSION['flash']['error'] = "Error deleting user: " . $e->getMessage();
    header("Location: admin_users.php");
    exit();
}
?>