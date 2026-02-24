<?php

require_once '../components/pdo.php';

try {
    $new_password = 'password123';
    $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?");
    $stmt->execute([$password_hash]);
    
    $count = $stmt->rowCount();
    
    echo "<h2 style='color: green;'>✓ Success!</h2>";
    echo "<p>Updated <strong>$count</strong> user(s) password.</p>";
    echo "<p><strong>New password for all users:</strong> <code>password123</code></p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>