<?php
session_start();
require_once '../components/pdo.php';
require_once '../components/auth.php';

// Check if admin
requireAdmin();

// Get search/filter parameters
$search = trim($_GET['search'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$sort = trim($_GET['sort'] ?? 'id');
$order = trim($_GET['order'] ?? 'ASC');

// Validate sort column
$allowed_sorts = ['id', 'username', 'email', 'role', 'firstname', 'lastname', 'created_at'];
if (!in_array($sort, $allowed_sorts)) {
    $sort = 'id';
}

// Validate order
if (!in_array(strtoupper($order), ['ASC', 'DESC'])) {
    $order = 'ASC';
}

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (username LIKE :search OR email LIKE :search OR firstname LIKE :search OR lastname LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($role_filter)) {
    $query .= " AND role = :role";
    $params[':role'] = $role_filter;
}

$query .= " ORDER BY $sort $order";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Error fetching users: " . $e->getMessage();
    $users = [];
}

// Get flash messages
$success = $_SESSION['flash']['success'] ?? null;
unset($_SESSION['flash']['success']);
$error = $_SESSION['flash']['error'] ?? null;
unset($_SESSION['flash']['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Users Management</title>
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .sidebar {
            display: inline-block;
            width: 20%;
            vertical-align: top;
            padding-right: 20px;
        }
        
        .content {
            display: inline-block;
            width: 78%;
            vertical-align: top;
        }
        
        .nav-box {
            background: white;
            border: 2px solid #333;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .nav-box h3 {
            margin-bottom: 15px;
            font-size: 16px;
            color: #333;
        }
        
        .nav-box ul {
            list-style: none;
        }
        
        .nav-box li {
            margin-bottom: 10px;
        }
        
        .nav-box a {
            color: #667eea;
            text-decoration: none;
            display: block;
            padding: 8px 0;
            border-radius: 3px;
        }
        
        .nav-box a:hover {
            background: #f0f0f0;
            text-decoration: underline;
        }
        
        .main-box {
            background: white;
            border: 2px solid #333;
            padding: 20px;
            margin-bottom: 20px;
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
        
        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-box input,
        .search-box select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .search-box input {
            flex: 1;
            min-width: 200px;
        }
        
        .search-box button {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .search-box button:hover {
            background: #5568d3;
        }
        
        .add-button {
            display: inline-block;
            padding: 10px 20px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .add-button:hover {
            background: #218838;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .users-table thead {
            background: #f8f9fa;
            border-bottom: 2px solid #ddd;
        }
        
        .users-table th {
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #333;
        }
        
        .users-table th a {
            color: #667eea;
            text-decoration: none;
        }
        
        .users-table th a:hover {
            text-decoration: underline;
        }
        
        .users-table tbody tr {
            border-bottom: 1px solid #ddd;
            transition: background 0.3s;
        }
        
        .users-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .users-table td {
            padding: 12px;
        }
        
        .role-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .role-admin {
            background: #cfe2ff;
            color: #084298;
        }
        
        .role-user {
            background: #e2e3e5;
            color: #383d41;
        }
        
        .actions {
            display: flex;
            gap: 4px;
            flex-direction: column;
            min-width: 80px;
        }
        
        .btn {
            padding: 4px 6px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: opacity 0.3s;
            white-space: nowrap;
        }
        
        .btn-view {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit {
            background: #ffc107;
            color: black;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>ADMIN VIEW — Users Management Dashboard</h1>
            <p style="font-size: 13px; color: #666;">Top Bar: [Nepomuceno UMS]</p>
        </div>
        <div class="header-info">
            <strong>Admin:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?><br>
            <a href="logout.php">[Logout]</a>
        </div>
    </div>
    
    <div class="container">
        <div class="sidebar">
            <div class="nav-box">
                <h3>Sidebar:</h3>
                <ul>
                    <li><a href="admin_users.php" style="font-weight: bold; color: #333;">• Dashboard</a></li>
                    <li><a href="admin_users.php">• Users</a></li>
                    <li><a href="#profile">• Profile</a></li>
                </ul>
            </div>
        </div>
        
        <div class="content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="main-box">
                <h3 style="margin-bottom: 15px; font-size: 16px;">Search / Filters:</h3>
                <form method="GET" class="search-box">
                    <input 
                        type="text" 
                        name="search" 
                        placeholder="Search by username, email, or name..." 
                        value="<?php echo htmlspecialchars($search); ?>"
                    >
                    <select name="role">
                        <option value="">All Roles</option>
                        <option value="admin" <?php if ($role_filter === 'admin') echo 'selected'; ?>>Admin</option>
                        <option value="user" <?php if ($role_filter === 'user') echo 'selected'; ?>>User</option>
                    </select>
                    <button type="submit">Search</button>
                </form>
            </div>
            
            <div class="main-box">
                <a href="admin_user_create.php" class="add-button">+ Add User</a>
                
                <?php if (empty($users)): ?>
                    <div class="empty-message">No users found.</div>
                <?php else: ?>
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th><a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&sort=id&order=<?php echo $sort === 'id' && $order === 'ASC' ? 'DESC' : 'ASC'; ?>">ID ↕</a></th>
                                <th><a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&sort=username&order=<?php echo $sort === 'username' && $order === 'ASC' ? 'DESC' : 'ASC'; ?>">Username ↕</a></th>
                                <th><a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&sort=email&order=<?php echo $sort === 'email' && $order === 'ASC' ? 'DESC' : 'ASC'; ?>">Email ↕</a></th>
                                <th><a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&sort=role&order=<?php echo $sort === 'role' && $order === 'ASC' ? 'DESC' : 'ASC'; ?>">Role ↕</a></th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Nationality</th>
                                <th>Contact</th>
                                <th><a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&sort=created_at&order=<?php echo $sort === 'created_at' && $order === 'ASC' ? 'DESC' : 'ASC'; ?>">Created ↕</a></th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['id']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></td>
                                    <td><?php echo htmlspecialchars($user['gender']); ?></td>
                                    <td><?php echo htmlspecialchars($user['nationality'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['contact_number'] ?? '-'); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="admin_user_edit.php?id=<?php echo $user['id']; ?>" class="btn btn-edit">Edit</a>
                                            <a href="admin_user_delete.php?id=<?php echo $user['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>