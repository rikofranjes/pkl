<?php
require_once 'config.php';

// Pastikan user adalah admin
if (!isAdmin()) {
    header('Location: login.php');
    exit();
}

// Dapatkan ID admin yang sedang login
$admin_id = $_SESSION['user_id'];

// Tampilkan semua notifikasi untuk admin ini
$notifications = $pdo->query("
    SELECT * FROM notifications 
    WHERE user_id = $admin_id 
    ORDER BY created_at DESC 
    LIMIT 10
")->fetchAll();

// Tampilkan halaman
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Notifications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container mt-4">
        <h1>🔔 Notifikasi Admin</h1>
        <p>Admin ID: <?= $admin_id ?></p>
        
        <div class="card mt-4">
            <div class="card-header">
                <h4>Daftar Notifikasi</h4>
            </div>
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="alert alert-info">Tidak ada notifikasi</div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1"><?= htmlspecialchars($notif['title']) ?></h5>
                                    <small><?= $notif['created_at'] ?></small>
                                </div>
                                <p class="mb-1"><?= nl2br(htmlspecialchars($notif['message'])) ?></p>
                                <small>ID: <?= $notif['id'] ?> | Type: <?= $notif['type'] ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-4">
            <h4>Informasi Database</h4>
            <?php
            // Tampilkan info database
            $dbInfo = $pdo->query("
                SELECT 
                    (SELECT COUNT(*) FROM notifications) as total_notifications,
                    (SELECT COUNT(*) FROM notifications WHERE user_id = $admin_id) as user_notifications,
                    (SELECT created_at FROM notifications ORDER BY created_at DESC LIMIT 1) as last_notification
            ")->fetch();
            ?>
            <ul>
                <li>Total Notifikasi: <?= $dbInfo['total_notifications'] ?></li>
                <li>Notifikasi untuk Admin Ini: <?= $dbInfo['user_notifications'] ?></li>
                <li>Notifikasi Terakhir: <?= $dbInfo['last_notification'] ?: 'Tidak ada' ?></li>
            </ul>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
