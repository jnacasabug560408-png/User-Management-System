<?php

require_once '../components/auth.php';
require_once '../components/pdo.php';

requireAdmin();

$error = '';
$success = '';
$user = null;

$user_id = intval($_GET['id'] ?? 0);

if ($user_id <= 0) {
    header("Location: admin_users.php");
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header("Location: admin_users.php");
        exit;
    }
} catch (PDOException $e) {
    $error = "Error fetching user: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $email = trim($_POST['email'] ?? '');
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $gender = $_POST['gender'] ?? 'other';
    $nationality = trim($_POST['nationality'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $role = $_POST['role'] ?? 'user';
    
    if (empty($email) || empty($firstname) || empty($lastname)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error = "Email already taken by another user.";
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET email = ?, firstname = ?, lastname = ?, gender = ?, nationality = ?, contact_number = ?, role = ?
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $email,
                    $firstname,
                    $lastname,
                    $gender,
                    $nationality,
                    $contact_number,
                    $role,
                    $user_id
                ]);
                
                header("Location: admin_users.php?msg=user_updated");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Error updating user: " . $e->getMessage();
        }
    }
}


// Use POST data if available, otherwise use database data
$form_data = [
    'username' => $_POST['username'] ?? $user['username'],
    'email' => $_POST['email'] ?? $user['email'],
    'firstname' => $_POST['firstname'] ?? $user['firstname'],
    'lastname' => $_POST['lastname'] ?? $user['lastname'],
    'gender' => $_POST['gender'] ?? $user['gender'],
    'nationality' => $_POST['nationality'] ?? $user['nationality'],
    'contact_number' => $_POST['contact_number'] ?? $user['contact_number'],
    'role' => $_POST['role'] ?? $user['role']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin</title>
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
        
        .header-info a {
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
        }
        
        .container {
            max-width: 600px;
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
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="password"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        button,
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-submit {
            background: #007bff;
            color: white;
            flex: 1;
        }
        
        .btn-submit:hover {
            background: #0056b3;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            flex: 1;
            text-align: center;
        }
        
        .btn-back:hover {
            background: #5a6268;
        }
        
        .password-note {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Edit User</h2>
        <a href="admin_users.php">← Back to Users</a>
    </div>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($user): ?>
        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly class="readonly">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="role">Role <span class="required">*</span></label>
                    <select id="role" name="role" required>
                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="firstname">First Name <span class="required">*</span></label>
                    <input type="text" id="firstname" name="firstname" value="<?php echo htmlspecialchars($user['firstname']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="lastname">Last Name <span class="required">*</span></label>
                    <input type="text" id="lastname" name="lastname" value="<?php echo htmlspecialchars($user['lastname']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender">
                        <option value="other" <?php echo $user['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                        <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nationality">Nationality</label>
                    <input type="text" id="nationality" name="nationality" value="<?php echo htmlspecialchars($user['nationality']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="contact_number">Contact Number</label>
                <input type="tel" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>">
            </div>
            
            <button type="submit">Update User</button>
            <a href="admin_users.php" class="back-link">Cancel</a>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>
