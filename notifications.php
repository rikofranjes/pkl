<?php
require_once 'config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Hanya admin yang bisa melihat notifikasi
if (!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin yang dapat melihat notifikasi.';
    header('Location: index.php');
    exit();
}

// Tandai notifikasi sebagai sudah dibaca jika ada parameter read
if (isset($_GET['read'])) {
    $notification_id = (int)$_GET['read'];
    markNotificationAsRead($notification_id, $_SESSION['user_id']);
    
    // Redirect ke halaman yang diminta jika ada
    if (isset($_GET['redirect'])) {
        header('Location: ' . $_GET['redirect']);
        exit();
    }
}

// Ambil daftar notifikasi
$notifications = getUserNotifications($_SESSION['user_id'], 20);

// Ambil daftar permintaan yang menunggu persetujuan dengan detail item
$pending_requests = [];
$stmt = $pdo->query("
    SELECT 
        sr.id as request_id,
        sr.request_date,
        sr.notes,
        sr.user_id as requester_id,
        u.username as requester_name,
        sri.id as item_id,
        sri.item_id as product_id,
        i.name as item_name,
        i.quantity as current_stock,
        sri.quantity as requested_quantity,
        i.unit as item_unit
    FROM stock_requests sr
    JOIN users u ON sr.user_id = u.id
    JOIN stock_request_items sri ON sr.id = sri.request_id
    JOIN items i ON sri.item_id = i.id
    WHERE sr.status = 'pending'
    ORDER BY sr.request_date DESC
");

// Group items by request
$grouped_requests = [];
foreach ($stmt->fetchAll() as $row) {
    $request_id = $row['request_id'];
    if (!isset($grouped_requests[$request_id])) {
        $grouped_requests[$request_id] = [
            'request_id' => $row['request_id'],
            'request_date' => $row['request_date'],
            'notes' => $row['notes'],
            'requester_id' => $row['requester_id'],
            'requester_name' => $row['requester_name'],
            'items' => []
        ];
    }
    $grouped_requests[$request_id]['items'][] = [
        'item_id' => $row['item_id'],
        'product_id' => $row['product_id'],
        'item_name' => $row['item_name'],
        'current_stock' => $row['current_stock'],
        'requested_quantity' => $row['requested_quantity'],
        'unit' => $row['item_unit']
    ];
}
$pending_requests = array_values($grouped_requests);

// Set judul halaman
$page_title = "Notifikasi & Persetujuan";
include 'header.php';
?>

<div class="container mt-4">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-12">
            <h2><i class="fas fa-bell"></i> Permintaan Menunggu Persetujuan</h2>
            <?php if (empty($pending_requests)): ?>
                <div class="alert alert-info">Tidak ada permintaan yang menunggu persetujuan.</div>
            <?php else: ?>
                <?php foreach ($pending_requests as $request): ?>
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                Permintaan #<?= $request['request_id'] ?> - 
                                <?= htmlspecialchars($request['requester_name']) ?> - 
                                <?= date('d/m/Y H:i', strtotime($request['request_date'])) ?>
                            </h5>
                            <div>
                                <a href="actions/approve_request.php?id=<?= $request['request_id'] ?>" 
                                   class="btn btn-sm btn-success"
                                   onclick="return confirm('Setujui permintaan ini?')">
                                    <i class="fas fa-check"></i> Setujui Semua
                                </a>
                                <button type="button" 
                                        class="btn btn-sm btn-danger reject-btn" 
                                        data-request-id="<?= $request['request_id'] ?>">
                                    <i class="fas fa-times"></i> Tolak
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($request['notes'])): ?>
                                <p><strong>Catatan:</strong> <?= htmlspecialchars($request['notes']) ?></p>
                            <?php endif; ?>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nama Barang</th>
                                            <th>Stok Tersedia</th>
                                            <th>Jumlah Diminta</th>
                                            <th>Satuan</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($request['items'] as $item): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($item['item_name']) ?></td>
                                                <td><?= $item['current_stock'] ?></td>
                                                <td><?= $item['requested_quantity'] ?></td>
                                                <td><?= $item['unit'] ?: 'pcs' ?></td>
                                                <td>
                                                    <?php if ($item['current_stock'] >= $item['requested_quantity']): ?>
                                                        <span class="badge bg-success">Stok Cukup</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Stok Kurang</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if (empty($pending_requests)): ?>
                <div class="alert alert-info">Tidak ada permintaan yang menunggu persetujuan.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Pemohon</th>
                                <th>Keterangan</th>
                                <th>Item</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $index => $request): 
                                // Ambil detail item permintaan
                                $stmt = $pdo->prepare("
                                    SELECT i.name, sri.quantity, i.unit 
                                    FROM stock_request_items sri
                                    JOIN items i ON sri.item_id = i.id
                                    WHERE sri.request_id = ?
                                ");
                                $stmt->execute([$request['request_id']]);
                                $items = $stmt->fetchAll();
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($request['request_date'])) ?></td>
                                <td><?= htmlspecialchars($request['requester_name']) ?></td>
                                <td><?= htmlspecialchars($request['notes']) ?: '-' ?></td>
                                <td>
                                    <?php foreach ($items as $item): ?>
                                        <div><?= htmlspecialchars($item['name']) ?>: 
                                            <span class="badge bg-primary">
                                                <?= number_format($item['quantity']) ?> <?= htmlspecialchars($item['unit']) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <span class="badge bg-warning">Menunggu</span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="actions/approve_request.php?id=<?= $request['request_id'] ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Setujui permintaan ini?')">
                                            <i class="fas fa-check"></i> Setuju
                                        </a>
                                        <a href="view_request.php?id=<?= $request['request_id'] ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-4">
            <h4><i class="fas fa-bell"></i> Notifikasi Terbaru</h4>
            <?php if (empty($notifications)): ?>
                <div class="alert alert-info">Tidak ada notifikasi.</div>
            <?php else: ?>
                <div class="list-group">
                    <?php foreach ($notifications as $notif): ?>
                        <?php 
                        // Dapatkan ID request dari notifikasi
                        $request_id = null;
                        if (preg_match('/Permintaan Stok Baru #(\d+)/', $notif['title'], $matches)) {
                            $request_id = $matches[1];
                        }
                        ?>
                        <div class="list-group-item <?= $notif['is_read'] ? '' : 'list-group-item-primary' ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?= htmlspecialchars($notif['title']) ?></h6>
                                <small><?= time_elapsed_string($notif['created_at']) ?></small>
                            </div>
                            <p class="mb-1"><?= htmlspecialchars($notif['message']) ?></p>
                            
                            <?php if ($request_id): ?>
                            <div class="mt-2">
                                <a href="actions/approve_request.php?id=<?= $request_id ?>" 
                                   class="btn btn-sm btn-success"
                                   onclick="return confirm('Setujui permintaan stok #<?= $request_id ?>?')">
                                    <i class="fas fa-check"></i> Setujui
                                </a>
                                <a href="view_request.php?id=<?= $request_id ?>" 
                                   class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-2 text-end">
                    <a href="all_notifications.php" class="text-muted">Lihat Semua Notifikasi</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi JavaScript lainnya bisa ditambahkan di sini
});
</script>

<?php
include 'footer.php';
?>
