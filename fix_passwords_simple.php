<?php
require_once '../components/pdo.php';

echo "<h2>🔧 Simple Password Fix</h2>";

// Step 1: Generate a fresh hash RIGHT NOW
$password = 'password123';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "<p><strong>Generated Hash:</strong></p>";
echo "<pre style='background: #f0f0f0; padding: 10px; border-radius: 5px; word-break: break-all;'>";
echo $hash;
echo "</pre>";

echo "<p><strong>Testing Hash:</strong></p>";
if (password_verify($password, $hash)) {
    echo "<p style='color: green; font-size: 18px;'>✅ Hash is VALID!</p>";
} else {
    echo "<p style='color: red;'>❌ Hash failed</p>";
    exit;
}

// Step 2: Update database with this exact hash
echo "<p><strong>Updating Database...</strong></p>";

try {
    // Use positional parameter instead of named parameter
    $query = "UPDATE users SET password = ?";
    $stmt = $pdo->prepare($query);
    $result = $stmt->execute([$hash]);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Database updated!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    exit;
}

// Step 3: Verify all users
echo "<p><strong>Verifying Users:</strong></p>";

try {
    $query = "SELECT id, username, password FROM users LIMIT 5";
    $stmt = $pdo->query($query);
    $users = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='margin-top: 10px;'>";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>ID</th>";
    echo "<th>Username</th>";
    echo "<th>Password Works?</th>";
    echo "</tr>";
    
    $count = 0;
    foreach ($users as $user) {
        $works = password_verify($password, $user['password']) ? '✅ YES' : '❌ NO';
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['username'] . "</td>";
        echo "<td style='text-align: center; font-weight: bold;'>" . $works . "</td>";
        echo "</tr>";
        if (password_verify($password, $user['password'])) $count++;
    }
    echo "</table>";
    
    echo "<p style='margin-top: 20px; font-size: 16px;'>";
    if ($count > 0) {
        echo "<strong style='color: green;'>✅ Passwords are working!</strong>";
    } else {
        echo "<strong style='color: red;'>❌ Passwords still not working</strong>";
    }
    echo "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Now Try Login:</h3>";
echo "<p>Go to: <strong>http://localhost/usermgmt/public/login.php</strong></p>";
echo "<p>Username: <strong>mcruz_admin</strong></p>";
echo "<p>Password: <strong>password123</strong></p>";
echo "<p>Should work now! ✅</p>";

?>