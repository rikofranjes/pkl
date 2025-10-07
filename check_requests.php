<?php
require_once 'config.php';

echo "<h1>Check Stock Requests</h1>";

try {
    // Check stock_requests
    echo "<h2>Stock Requests</h2>";
    $stmt = $pdo->query("SELECT * FROM stock_requests ORDER BY id DESC LIMIT 10");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($requests)) {
        echo "No stock requests found.\n";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Reference</th><th>User ID</th><th>Customer</th><th>Status</th><th>Date</th></tr>";
        foreach ($requests as $req) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($req['id']) . "</td>";
            echo "<td>" . htmlspecialchars($req['reference_number'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($req['user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($req['customer_name']) . "</td>";
            echo "<td>" . htmlspecialchars($req['status']) . "</td>";
            echo "<td>" . htmlspecialchars($req['request_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check stock_request_items
    echo "<h2>Stock Request Items</h2>";
    $stmt = $pdo->query("SELECT * FROM stock_request_items ORDER BY id DESC LIMIT 10");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($items)) {
        echo "No stock request items found.\n";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Request ID</th><th>Item ID</th><th>Quantity</th><th>Available</th></tr>";
        foreach ($items as $item) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($item['id']) . "</td>";
            echo "<td>" . htmlspecialchars($item['request_id']) . "</td>";
            echo "<td>" . htmlspecialchars($item['item_id']) . "</td>";
            echo "<td>" . htmlspecialchars($item['quantity']) . "</td>";
            echo "<td>" . htmlspecialchars($item['available_stock']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check notifications
    echo "<h2>Recent Notifications</h2>";
    $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($notifications)) {
        echo "No notifications found.\n";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>User ID</th><th>Title</th><th>Message</th><th>Created At</th></tr>";
        foreach ($notifications as $notif) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($notif['id']) . "</td>";
            echo "<td>" . htmlspecialchars($notif['user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($notif['title']) . "</td>";
            echo "<td>" . nl2br(htmlspecialchars(substr($notif['message'], 0, 100))) . "...</td>";
            echo "<td>" . htmlspecialchars($notif['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<div style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    
    // Show SQL error if any
    $errorInfo = $pdo->errorInfo();
    if (!empty($errorInfo[2])) {
        echo "<div style='color:red;'>SQL Error: " . htmlspecialchars($errorInfo[2]) . "</div>";
    }
}
?>
