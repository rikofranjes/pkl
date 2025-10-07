<?php
require_once 'config.php';

echo "<h1>Perbaikan Tabel Notifikasi</h1>";

try {
    // Cek apakah tabel notifications ada
    $tableExists = $pdo->query("SHOW TABLES LIKE 'notifications'")->rowCount() > 0;
    
    if (!$tableExists) {
        // Buat tabel notifications jika belum ada
        $pdo->exec("
            CREATE TABLE notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type VARCHAR(20) DEFAULT 'info',
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        echo "<div class='alert alert-success'>✅ Tabel notifications berhasil dibuat</div>";
    } else {
        echo "<div class='alert alert-info'>ℹ️ Tabel notifications sudah ada</div>";
    }
    
    // Cek struktur tabel
    $columns = [
        'id', 'user_id', 'title', 'message', 'type', 'is_read', 'created_at'
    ];
    
    $stmt = $pdo->query("DESCRIBE notifications");
    $existingColumns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
    }
    
    echo "<h3>Struktur Tabel:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        if (in_array($column, $existingColumns)) {
            echo "<li>✅ Kolom $column ada</li>";
        } else {
            echo "<li style='color:red;'>❌ Kolom $column tidak ditemukan</li>";
        }
    }
    echo "</ul>";
    
    // Cek foreign key
    $fkExists = false;
    $stmt = $pdo->query("
        SELECT * FROM information_schema.TABLE_CONSTRAINTS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'notifications' 
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<div>✅ Foreign key constraint ada</div>";
        $fkExists = true;
    } else {
        echo "<div style='color:orange;'>⚠️ Foreign key constraint tidak ditemukan</div>";
    }
    
    // Coba tambahkan notifikasi test
    echo "<h3>Mencoba menambahkan notifikasi test...</h3>";
    $admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch();
    
    if ($admin) {
        $testTitle = "Test Notifikasi " . date('Y-m-d H:i:s');
        $testMessage = "Ini adalah pesan notifikasi test";
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'info')
        ");
        
        $result = $stmt->execute([$admin['id'], $testTitle, $testMessage]);
        
        if ($result) {
            $lastId = $pdo->lastInsertId();
            echo "<div class='alert alert-success'>✅ Notifikasi test berhasil ditambahkan (ID: $lastId)</div>";
            
            // Tampilkan notifikasi terbaru
            $notif = $pdo->query("SELECT * FROM notifications WHERE id = $lastId")->fetch();
            echo "<pre>";
            print_r($notif);
            echo "</pre>";
        } else {
            $error = $stmt->errorInfo();
            echo "<div class='alert alert-danger'>❌ Gagal menambahkan notifikasi: " . htmlspecialchars($error[2]) . "</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>⚠️ Admin tidak ditemukan</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<!-- Tambahkan Bootstrap untuk tampilan lebih baik -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<div class='container mt-4'>
    <div class='card'>
        <div class='card-body'>
            <?php if(isset($result) && $result): ?>
                <div class='alert alert-success'>✅ Perbaikan berhasil!</div>
            <?php endif; ?>
            
            <a href='test_notif.php' class='btn btn-primary mt-3'>Kembali ke Halaman Test Notifikasi</a>
        </div>
    </div>
</div>
