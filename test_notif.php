<?php
require_once 'config.php';

// Dapatkan ID admin
$admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch();

if ($admin) {
    // Tes fungsi addNotification
    $result = addNotification(
        $admin['id'],
        'Test Notifikasi',
        'Ini adalah pesan notifikasi test',
        'info'
    );
    
    if ($result) {
        echo "<h2>✅ Notifikasi berhasil dikirim ke admin ID: " . $admin['id'] . "</h2>";
    } else {
        echo "<h2 style='color:red;'>❌ Gagal mengirim notifikasi</h2>";
        
        // Tampilkan error SQL jika ada
        $error = $pdo->errorInfo();
        if (!empty($error[2])) {
            echo "<div style='color:red;'><strong>Error:</strong> " . htmlspecialchars($error[2]) . "</div>";
        }
    }
    
    // Tampilkan notifikasi terbaru
    $notifications = $pdo->query("
        SELECT * FROM notifications 
        WHERE user_id = " . $admin['id'] . " 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    echo "<h3>📋 Daftar Notifikasi Terbaru:</h3>";
    if (empty($notifications)) {
        echo "<p>Tidak ada notifikasi</p>";
    } else {
        echo "<ul style='list-style: none; padding: 0;'>";
        foreach ($notifications as $notif) {
            echo "<li style='background: #f8f9fa; margin-bottom: 10px; padding: 10px; border-radius: 5px;'>";
            echo "<strong>" . htmlspecialchars($notif['title']) . "</strong><br>";
            echo nl2br(htmlspecialchars($notif['message']));
            echo "<br><small style='color: #6c757d;'>" . $notif['created_at'] . "</small>";
            echo "</li>";
        }
        echo "</ul>";
    }
    
    // Tampilkan tombol untuk refresh
    echo "<p><a href='test_notif.php' class='btn btn-primary'>Refresh Notifikasi</a></p>";
    
} else {
    echo "<div class='alert alert-danger'>Tidak ada admin yang ditemukan</div>";
}
?>

<!-- Tambahkan Bootstrap untuk tampilan lebih baik -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<div class='container mt-4'>
    <h1>🔔 Tes Notifikasi</h1>
    <div class='card mt-4'>
        <div class='card-body'>
            <?php if(isset($result) && $result): ?>
                <div class='alert alert-success'>Notifikasi berhasil dikirim!</div>
            <?php elseif(isset($result)): ?>
                <div class='alert alert-danger'>Gagal mengirim notifikasi. Lihat pesan di atas.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
