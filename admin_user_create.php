<?php
session_start();
require_once '../components/pdo.php';
require_once '../components/auth.php';

// Check if admin
requireAdmin();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Other');
    $nationality = trim($_POST['nationality'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $role = trim($_POST['role'] ?? 'user');
    
    // Validation
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($firstname)) {
        $errors[] = "First name is required.";
    }
    
    if (empty($lastname)) {
        $errors[] = "Last name is required.";
    }
    
    // Check if username already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            if ($stmt->fetch()) {
                $errors[] = "Username already exists.";
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already exists.";
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    // Insert user
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            $query = "INSERT INTO users (username, email, password, firstname, lastname, gender, nationality, contact_number, role) 
                      VALUES (:username, :email, :password, :firstname, :lastname, :gender, :nationality, :contact_number, :role)";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashed_password,
                ':firstname' => $firstname,
                ':lastname' => $lastname,
                ':gender' => $gender,
                ':nationality' => $nationality,
                ':contact_number' => $contact_number,
                ':role' => $role
            ]);
            
            $success = true;
            $_SESSION['flash']['success'] = "User created successfully!";
            header("Location: admin_users.php");
            exit();
        } catch (Exception $e) {
            $errors[] = "Error creating user: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New User - Admin</title>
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
            background: #28a745;
            color: white;
            flex: 1;
        }
        
        .btn-submit:hover {
            background: #218838;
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
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Add New User</h1>
        </div>
        <div>
            <a href="logout.php">[Logout]</a>
        </div>
    </div>
    
    <div class="container">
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
            <h2>User Information</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstname">First Name *</label>
                        <input 
                            type="text" 
                            id="firstname" 
                            name="firstname" 
                            required
                            value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>"
                        >
                    </div>
                    <div class="form-group">
                        <label for="lastname">Last Name *</label>
                        <input 
                            type="text" 
                            id="lastname" 
                            name="lastname" 
                            required
                            value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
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
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="Other" <?php if (($_POST['gender'] ?? 'Other') === 'Other') echo 'selected'; ?>>Other</option>
                            <option value="Male" <?php if (($_POST['gender'] ?? '') === 'Male') echo 'selected'; ?>>Male</option>
                            <option value="Female" <?php if (($_POST['gender'] ?? '') === 'Female') echo 'selected'; ?>>Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="user" <?php if (($_POST['role'] ?? 'user') === 'user') echo 'selected'; ?>>User</option>
                            <option value="admin" <?php if (($_POST['role'] ?? '') === 'admin') echo 'selected'; ?>>Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="nationality">Nationality</label>
                    <input 
                        type="text" 
                        id="nationality" 
                        name="nationality"
                        value="<?php echo htmlspecialchars($_POST['nationality'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input 
                        type="text" 
                        id="contact_number" 
                        name="contact_number"
                        value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Create User</button>
                    <a href="admin_users.php" class="btn btn-back">Back to Users</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>