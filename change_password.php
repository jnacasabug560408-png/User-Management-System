<?php
session_start();
require_once '../components/pdo.php';
require_once '../components/auth.php';

// Check if logged in
requireLogin();

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Fetch current user
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['flash']['error'] = "User not found.";
        header("Location: logout.php");
        exit();
    }
} catch (Exception $e) {
    $_SESSION['flash']['error'] = "Error fetching user: " . $e->getMessage();
    header("Location: logout.php");
    exit();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($current_password)) {
        $errors[] = "Current password is required.";
    } elseif (!password_verify($current_password, $user['password'])) {
        $errors[] = "Current password is incorrect.";
    }
    
    if (empty($new_password)) {
        $errors[] = "New password is required.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New password and confirmation do not match.";
    }
    
    if (!empty($new_password) && $current_password === $new_password) {
        $errors[] = "New password must be different from current password.";
    }
    
    // Update password
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt->execute([
                ':password' => $hashed_password,
                ':id' => $user_id
            ]);
            
            $success = "Password changed successfully!";
            
            // Clear form
            $current_password = '';
            $new_password = '';
            $confirm_password = '';
        } catch (Exception $e) {
            $errors[] = "Error updating password: " . $e->getMessage();
        }
    }
}

// Get flash messages
$flash_success = $_SESSION['flash']['success'] ?? null;
unset($_SESSION['flash']['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Nepomuceno UMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        
        .header {
            background: white;
            border-bottom: 2px solid #333;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 24px;
            color: #333;
        }
        
        .header-info {
            text-align: right;
            font-size: 14px;
            color: #666;
        }
        
        .header-info a {
            color: #667eea;
            text-decoration: none;
            margin-left: 10px;
            font-weight: bold;
        }
        
        .header-info a:hover {
            text-decoration: underline;
        }
        
        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .form-box {
            background: white;
            border: 2px solid #333;
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .form-box h2 {
            margin-bottom: 20px;
            font-size: 18px;
            color: #333;
        }
        
        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert ul {
            margin-left: 20px;
            margin-top: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
            font-size: 14px;
        }
        
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            transition: border-color 0.3s;
        }
        
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        button,
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-submit {
            background: #28a745;
            color: white;
        }
        
        .btn-submit:hover {
            background: #218838;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
        }
        
        .btn-back:hover {
            background: #5a6268;
        }
        
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 13px;
            color: #004085;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Change Password</h1>
        </div>
        <div class="header-info">
            <strong>User:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?><br>
            <a href="logout.php">[Logout]</a>
        </div>
    </div>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($flash_success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($flash_success); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="form-box">
            <h2>Change Your Password</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="current_password">Current Password *</label>
                    <input 
                        type="password" 
                        id="current_password" 
                        name="current_password" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password *</label>
                    <input 
                        type="password" 
                        id="new_password" 
                        name="new_password" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        required
                    >
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Update Password</button>
                    <a href="profile.php" class="btn btn-back">Back to Profile</a>
                </div>
            </form>
            
            <div class="info-box">
                <strong>Password Requirements:</strong><br>
                • Minimum 6 characters<br>
                • Must be different from current password<br>
                • Must match the confirmation
            </div>
        </div>
    </div>
</body>
</html>