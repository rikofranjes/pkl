<?php
require_once '../config.php';

// Pastikan user adalah admin
if (!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin yang dapat menolak permintaan.';
    header('Location: ../index.php');
    exit();
}

// Pastikan ada ID permintaan yang valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'ID permintaan tidak valid.';
    header('Location: ../index.php');
    exit();
}

$request_id = (int)$_GET['id'];
$rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';

// Jika form penolakan dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($rejection_reason)) {
    try {
        // Mulai transaksi
        $pdo->beginTransaction();
        
        // 1. Dapatkan detail permintaan dan user yang mengajukan
        $stmt = $pdo->prepare("
            SELECT sr.user_id, sr.reference_number, u.username as requester_name
            FROM stock_requests sr
            JOIN users u ON sr.user_id = u.id
            WHERE sr.id = ? AND sr.status = 'pending'
        ");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            throw new Exception('Permintaan tidak ditemukan atau sudah diproses.');
        }
        
        // 2. Update status permintaan menjadi ditolak
        $stmt = $pdo->prepare("
            UPDATE stock_requests 
            SET status = 'rejected', 
                processed_by = ?, 
                processed_at = NOW(),
                rejection_reason = ?
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->execute([$_SESSION['user_id'], $rejection_reason, $request_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal memperbarui status permintaan. Mungkin permintaan sudah diproses.');
        }
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal memperbarui status permintaan. Mungkin permintaan sudah diproses.');
        }
        
        // 3. Kirim notifikasi ke sales yang mengajukan
        $title = "Permintaan Stok Ditolak";
        $message = "Permintaan stok #" . $request_id . " telah ditolak. Alasan: " . $rejection_reason;
        
        addNotification($request['user_id'], $title, $message, 'danger');
        
        // Commit transaksi
        $pdo->commit();
        
        $_SESSION['success'] = "Permintaan stok #" . $request_id . " berhasil ditolak.";
        
    } catch (Exception $e) {
        // Rollback transaksi jika terjadi error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error'] = 'Gagal menolak permintaan: ' . $e->getMessage();
    }
    
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../notifications.php'));
    exit();
}

// Jika tidak ada alasan penolakan, tampilkan form
include '../header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fas fa-times-circle"></i> Tolak Permintaan Stok #<?= $request_id ?></h5>
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="rejection_reason" class="form-label">Alasan Penolakan</label>
                            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="../notifications.php" class="btn btn-secondary me-md-2">Batal</a>
                            <button type="submit" class="btn btn-danger">Tolak Permintaan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
