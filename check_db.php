<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/php/logs/php_errors.log');

echo "<h1>System Check</h1>";

// Display PHP info
echo "<h2>PHP Configuration</h2>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "Error Log: " . ini_get('error_log') . "\n";
echo "Display Errors: " . ini_get('display_errors') . "\n";
echo "Log Errors: " . ini_get('log_errors') . "\n";
echo "</pre>";

echo "<h2>Database Check</h2>";

try {
    require_once 'config.php';
    
    // Test database connection
    $pdo->query("SELECT 1");
    echo "<div class='alert alert-success'>✓ Connected to database successfully</div>";
} catch (PDOException $e) {
    die("<div class='alert alert-danger'>✗ Database connection failed: " . $e->getMessage() . "</div>");
}

// Fungsi untuk mengecek tabel
$required_tables = ['stock_requests', 'stock_request_items', 'notifications', 'stock_history'];

echo "<h2>Checking Required Tables</h2>";

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Table</th><th>Exists</th><th>Row Count</th><th>Structure</th></tr>";

foreach ($required_tables as $table) {
    try {
        // Cek apakah tabel ada
        $exists = $pdo->query("SHOW TABLES LIKE '$table'")->rowCount() > 0;
        echo "<tr>";
        echo "<td>$table</td>";
        echo "<td>".($exists ? "✅" : "❌")."</td>";
        
        if ($exists) {
            // Hitung jumlah baris
            $count = $pdo->query("SELECT COUNT(*) as cnt FROM $table")->fetch()['cnt'];
            echo "<td>$count rows</td>";
            
            // Dapatkan struktur tabel
            $columns = $pdo->query("DESCRIBE $table")->fetchAll(PDO::FETCH_COLUMN);
            echo "<td><pre>".implode("\n", $columns)."</pre></td>";
        } else {
            echo "<td colspan='2'>Table does not exist</td>";
        }
        
        echo "</tr>";
    } catch (Exception $e) {
        echo "<tr><td>$table</td><td colspan='3'>Error: ".$e->getMessage()."</td></tr>";
    }
}

echo "</table>";

// Check error log
echo "<h2>Error Log</h2>";
$log_file = 'C:/xampp/php/logs/php_errors.log';
if (file_exists($log_file)) {
    $log_entries = file($log_file);
    if (!empty($log_entries)) {
        $last_entries = array_slice($log_entries, -10); // Show last 10 entries
        echo "<pre style='max-height: 300px; overflow-y: auto;'>";
        echo "Log file: " . htmlspecialchars($log_file) . "\n\n";
        echo htmlspecialchars(implode("", $last_entries));
        echo "</pre>";
    } else {
        echo "Error log is empty.";
    }
} else {
    echo "Creating error log file at: " . htmlspecialchars($log_file) . "<br>";
    if (touch($log_file)) {
        echo "Error log file created successfully. Refresh to see errors.";
    } else {
        echo "Failed to create error log file. Please check directory permissions:";
        echo "<pre>mkdir C:\\xampp\\php\\logs
icacls \"C:\\xampp\\php\\logs\" /grant \"IUSR:(OI)(CI)F\" /T</pre>";
    }
}

// Test error logging
$test_message = "[" . date('Y-m-d H:i:s') . "] Test error message from check_db.php\n";
error_log($test_message);

// Display current directory and permissions
echo "<h2>Directory Info</h2>";
echo "<pre>";
echo "Current Directory: " . __DIR__ . "\n";
echo "Is Writable: " . (is_writable(__DIR__) ? 'Yes' : 'No') . "\n";
echo "Log Directory: C:\\xampp\\php\\logs\n";
echo "Log File Writable: " . (is_writable('C:\\xampp\\php\\logs') ? 'Yes' : 'No') . "\n";
echo "</pre>";
?>
