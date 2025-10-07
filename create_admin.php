<?php
require_once 'config.php';

// Create admin user
$username = 'admin';
$email = 'admin@example.com';
$password = 'admin123'; // You should change this to a strong password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // Check if users table has role column, if not add it
    $pdo->exec("ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `role` ENUM('admin', 'user') DEFAULT 'user' NOT NULL");
    
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->rowCount() > 0) {
        // Admin exists, update to admin
        $sql = "UPDATE users SET username = ?, email = ?, password = ?, role = 'admin' WHERE username = ? OR email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $email, $hashed_password, $username, $email]);
        echo "Admin account updated successfully!<br>";
    } else {
        // Create new admin
        $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $email, $hashed_password]);
        echo "Admin account created successfully!<br>";
    }
    
    echo "Username: " . htmlspecialchars($username) . "<br>";
    echo "Password: " . htmlspecialchars($password) . "<br>";
    echo "<a href='login.php'>Go to Login Page</a>";
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
