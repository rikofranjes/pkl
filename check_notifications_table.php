<?php
require_once 'config.php';

echo "<h1>Check Notifications Table</h1>";

try {
    // Check table structure
    $stmt = $pdo->query("DESCRIBE notifications");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>Table Structure</h2>";
    echo "<pre>";
    foreach ($columns as $column) {
        echo "- $column\n";
    }
    echo "</pre>";
    
    // Check if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM notifications");
    $count = $stmt->fetch()['count'];
    
    echo "<h2>Total Notifications: $count</h2>";
    
    // Show recent notifications if any
    if ($count > 0) {
        $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5");
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Recent Notifications</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>User ID</th><th>Title</th><th>Message</th><th>Type</th><th>Read</th><th>Created At</th></tr>";
        
        foreach ($notifications as $notif) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($notif['id']) . "</td>";
            echo "<td>" . htmlspecialchars($notif['user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($notif['title']) . "</td>";
            echo "<td>" . nl2br(htmlspecialchars(substr($notif['message'], 0, 50))) . "...</td>";
            echo "<td>" . htmlspecialchars($notif['type']) . "</td>";
            echo "<td>" . ($notif['is_read'] ? 'Yes' : 'No') . "</td>";
            echo "<td>" . htmlspecialchars($notif['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<div style='color:red;'>Error: " . $e->getMessage() . "</div>";
    
    // Show SQL to create table if it doesn't exist
    if (strpos($e->getMessage(), 'Base table or view not found') !== false) {
        echo "<h3>SQL to create notifications table:</h3>";
        echo "<pre>";
        echo "CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        echo "</pre>";
    }
}
?>
