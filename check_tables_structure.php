<?php
require_once 'config.php';

$tables = ['stock_requests', 'stock_request_items', 'items'];

foreach ($tables as $table) {
    echo "<h2>Struktur Tabel: $table</h2>";
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
            echo "<td>" . (isset($col['Default']) ? htmlspecialchars($col['Default']) : 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($col['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        // Tampilkan data contoh
        echo "<h4>Contoh Data (5 baris terbaru):</h4>";
        $data = $pdo->query("SELECT * FROM $table ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($data) > 0) {
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            // Header
            echo "<tr>";
            foreach (array_keys($data[0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
            // Data
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>" . (is_null($value) ? 'NULL' : htmlspecialchars(substr($value, 0, 50))) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "Tidak ada data.";
        }
        
    } catch (Exception $e) {
        echo "<div style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
    echo "<hr>";
}
?>
