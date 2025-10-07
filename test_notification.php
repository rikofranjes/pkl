<?php
require_once 'config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    die("Silakan login terlebih dahulu");
}

// Dapatkan ID admin pertama
$admin = $pdo->query("SELECT id, username FROM users WHERE role = 'admin' LIMIT 1")->fetch();

if (!$admin) {
    die("Tidak ada admin yang ditemukan");
}

$admin_id = $admin['id'];
$admin_username = $admin['username'];
$title = "Test Notifikasi";
$message = "Ini adalah pesan notifikasi test yang dikirim pada " . date('Y-m-d H:i:s');

// Cek struktur tabel notifications
echo "<h2>Mengirim Notifikasi Test</h2>";
try {
    // Cek apakah tabel notifications ada
    $tableExists = $pdo->query("SHOW TABLES LIKE 'notifications'")->rowCount() > 0;
    
    if (!$tableExists) {
        die("<div style='color:red;'>Error: Tabel 'notifications' tidak ditemukan di database.</div>");
    }
    
    // Tampilkan struktur tabel
    echo "<h3>Struktur Tabel Notifikasi:</h3>";
    $columns = $pdo->query("DESCRIBE notifications")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($col['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Coba tambahkan notifikasi
    echo "<h3>Mencoba Mengirim Notifikasi</h3>";
    echo "<p>Mengirim ke Admin: $admin_username (ID: $admin_id)</p>";
    echo "<p>Judul: $title</p>";
    echo "<p>Pesan: $message</p>";
    
    // Debug: Tampilkan query yang akan dijalankan
    echo "<h4>Query yang akan dijalankan:</h4>";
    $debug_query = "INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'info', 0, NOW())";
    echo "<pre>" . htmlspecialchars($debug_query) . "</pre>";
    
    // Eksekusi query langsung untuk debugging
    echo "<h4>Hasil Eksekusi Langsung:</h4>";
    $stmt = $pdo->prepare($debug_query);
    $result = $stmt->execute([$admin_id, $title, $message]);
    
    if ($result) {
        $lastId = $pdo->lastInsertId();
        echo "<div style='color:green; font-weight:bold;'>Notifikasi berhasil dikirim! (ID: $lastId)</div>";
        
        // Tampilkan notifikasi yang baru saja dibuat
        $new_notif = $pdo->query("SELECT * FROM notifications WHERE id = $lastId")->fetch();
        echo "<h4>Detail Notifikasi:</h4>";
        echo "<pre>" . print_r($new_notif, true) . "</pre>";
    } else {
        $error = $stmt->errorInfo();
        echo "<div style='color:red; font-weight:bold;'>Gagal mengirim notifikasi:</div>";
        echo "<pre>" . print_r($error, true) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<div style='color:red; font-weight:bold;'>Terjadi Exception:</div>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<div>File: " . $e->getFile() . " (Line: " . $e->getLine() . ")</div>";
    echo "<h4>Backtrace:</h4><pre>";
    debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
    echo "</pre>";
}

echo "<hr>";
// Tampilkan notifikasi terbaru
echo "<h3>5 Notifikasi Terbaru:</h3>";
$recent = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5")->fetchAll();
if (count($recent) > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Judul</th><th>Pesan</th><th>Dibaca</th><th>Dibuat</th></tr>";
    foreach ($recent as $notif) {
        echo "<tr>";
        echo "<td>" . $notif['id'] . "</td>";
        echo "<td>" . $notif['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($notif['title']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($notif['message'], 0, 50)) . "...</td>";
        echo "<td>" . ($notif['is_read'] ? 'Ya' : 'Tidak') . "</td>";
        echo "<td>" . $notif['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div style='color:orange;'>Tidak ada notifikasi yang ditemukan.</div>";
}
?>
