<?php
require_once 'config.php';

echo "<h2>Memperbaiki Struktur Database</h2>";

// Nonaktifkan foreign key check sementara
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");

try {
    // 1. Buat tabel stock_requests
    $sql = "CREATE TABLE IF NOT EXISTS stock_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        notes TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        processed_by INT NULL,
        processed_at TIMESTAMP NULL,
        rejection_reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "<p>Tabel stock_requests sudah siap</p>";

    // 2. Buat tabel stock_request_items
    $sql = "CREATE TABLE IF NOT EXISTS stock_request_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL,
        item_id INT NOT NULL,
        quantity INT NOT NULL,
        available_stock INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (request_id) REFERENCES stock_requests(id) ON DELETE CASCADE,
        FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "<p>Tabel stock_request_items sudah siap</p>";

    // 3. Buat tabel notifications jika belum ada
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        is_read TINYINT(1) DEFAULT 0,
        related_id INT NULL,
        related_type VARCHAR(50) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "<p>Tabel notifications sudah siap</p>";

    // 4. Tambahkan kolom reference_id dan reference_type ke stock_history jika belum ada
    $columns = $pdo->query("SHOW COLUMNS FROM stock_history LIKE 'reference_id'")->fetch();
    if (!$columns) {
        $pdo->exec("ALTER TABLE stock_history 
                   ADD COLUMN reference_id INT NULL,
                   ADD COLUMN reference_type VARCHAR(50) NULL");
        echo "<p>Kolom reference_id dan reference_type berhasil ditambahkan ke stock_history</p>";
    }

    echo "<h3>Proses perbaikan selesai!</h3>";
    echo "<p><a href='check_tables.php' class='btn btn-primary'>Periksa Struktur Tabel</a></p>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'><strong>Error:</strong> " . $e->getMessage() . "</div>";
} finally {
    // Aktifkan kembali foreign key check
    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
}
?>
