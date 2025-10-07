<?php
require_once 'config.php';

// Check if admin already exists
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
$admin = $stmt->fetch();

if ($admin) {
    echo "<div style='color:orange;'>Admin user already exists:</div>";
    echo "<pre>";
    print_r($admin);
    echo "</pre>";
} else {
    // Create admin user
    $username = 'admin';
    $password = 'admin123'; // Change this to a strong password in production
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $email = 'admin@example.com';
    $fullname = 'Administrator';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, email, fullname, role, created_at)
            VALUES (?, ?, ?, ?, 'admin', NOW())
        ");
        $stmt->execute([$username, $hashed_password, $email, $fullname]);
        
        $admin_id = $pdo->lastInsertId();
        echo "<div style='color:green;'>Admin user created successfully!</div>";
        echo "<pre>";
        echo "Username: admin\n";
        echo "Password: admin123\n";
        echo "</pre>";
        echo "<p style='color:red;'>IMPORTANT: Please change the default password immediately!</p>";
    } catch (PDOException $e) {
        echo "<div style='color:red;'>Error creating admin user: " . $e->getMessage() . "</div>";
        
        // Show more detailed error if available
        $errorInfo = $pdo->errorInfo();
        if (!empty($errorInfo[2])) {
            echo "<div>SQL Error: " . htmlspecialchars($errorInfo[2]) . "</div>";
        }
    }
}

// Show all admin users
$stmt = $pdo->query("SELECT id, username, email, role, created_at FROM users WHERE role = 'admin'");
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($admins)) {
    echo "<h3>Admin Users</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created At</th></tr>";
    foreach ($admins as $admin) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($admin['id']) . "</td>";
        echo "<td>" . htmlspecialchars($admin['username']) . "</td>";
        echo "<td>" . htmlspecialchars($admin['email']) . "</td>";
        echo "<td>" . htmlspecialchars($admin['role']) . "</td>";
        echo "<td>" . htmlspecialchars($admin['created_at']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
