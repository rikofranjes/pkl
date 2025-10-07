<?php
require_once 'config.php';

try {
    // Check if stock_requests table exists
    $tables = [
        'stock_requests',
        'stock_request_items',
        'notifications',
        'stock_history'
    ];
    
    echo "<h2>Checking Database Tables</h2>";
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        echo "Table '$table': " . ($exists ? "Exists" : "<span style='color:red'>Does not exist</span>") . "<br>";
        
        if ($exists) {
            // Show table structure
            echo "<pre>Table structure for $table:\n";
            $columns = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $col) {
                echo "- {$col['Field']} ({$col['Type']})\n";
            }
            echo "</pre>";
            
            // Show row count
            $count = $pdo->query("SELECT COUNT(*) as cnt FROM $table")->fetch()['cnt'];
            echo "Rows: $count<br><br>";
        }
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
