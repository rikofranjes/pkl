<?php
require_once '../config.php';

// Pastikan user adalah admin
if (!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin yang dapat menyetujui permintaan.';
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

try {
    // Mulai transaksi
    $pdo->beginTransaction();
    
    // 1. Dapatkan detail permintaan
    $stmt = $pdo->prepare("
        SELECT sr.id, sr.user_id, u.username, sr.request_date, sr.notes
        FROM stock_requests sr
        JOIN users u ON sr.user_id = u.id
        WHERE sr.id = ? AND sr.status = 'pending'
        LIMIT 1
    ");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();
    
    if (!$request) {
        throw new Exception('Permintaan tidak ditemukan atau sudah diproses.');
    }
    
    // 2. Dapatkan item-item dalam permintaan
    $stmt = $pdo->prepare("
        SELECT sri.id as request_item_id, sri.item_id, i.name as item_name, 
               sri.quantity as requested_quantity, i.quantity as current_stock,
               COALESCE(i.unit, 'pcs') as unit
        FROM stock_request_items sri
        JOIN items i ON sri.item_id = i.id
        WHERE sri.request_id = ?
    ");
    $stmt->execute([$request_id]);
    $request_items = $stmt->fetchAll();
    
    if (empty($request_items)) {
        throw new Exception('Tidak ada item dalam permintaan ini.');
    }
    
    // 3. Validasi stok tersedia untuk semua item
    foreach ($request_items as $item) {
        if ($item['current_stock'] < $item['requested_quantity']) {
            throw new Exception('Stok tidak mencukupi untuk item: ' . $item['item_name'] . 
                             ' (Tersedia: ' . $item['current_stock'] . ' ' . $item['unit'] . 
                             ', Diminta: ' . $item['requested_quantity'] . ' ' . $item['unit'] . ')');
        }
    }
    
    // 4. Update status permintaan
    $stmt = $pdo->prepare("
        UPDATE stock_requests 
        SET status = 'approved', 
            processed_by = ?, 
            processed_at = NOW() 
        WHERE id = ? AND status = 'pending'
    ");  
    $stmt->execute([$_SESSION['user_id'], $request_id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Gagal memperbarui status permintaan. Mungkin permintaan sudah diproses.');
    }
    
    // 5. Kurangi stok untuk setiap item
    foreach ($request_items as $item) {
        // Hitung stok baru
        $new_stock = $item['current_stock'] - $item['requested_quantity'];
        
        // Update stok 
        $stmt = $pdo->prepare("UPDATE items SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_stock, $item['item_id']]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal memperbarui stok untuk item: ' . $item['item_name']);
        }
        
        // Catat dalam riwayat stok
        $stmt = $pdo->prepare("
            INSERT INTO stock_history 
            (item_id, user_id, quantity, type, reference_id, notes, created_at)
            VALUES (?, ?, ?, 'out', ?, ?, NOW())
        ");
        $stmt->execute([
            $item['item_id'], 
            $_SESSION['user_id'],
            $item['requested_quantity'] * -1, 
            $request_id,
            'Permintaan disetujui #' . $request_id
        ]);
        
        error_log("Stok berhasil dikurangi - Item ID: {$item['item_id']}, Jumlah: -{$item['requested_quantity']}, Stok Sekarang: $new_stock");
    }
    
    // 6. Kirim notifikasi ke sales yang mengajukan
    $title = "Permintaan Stok Disetujui";
    $message = "Permintaan stok #" . $request_id . " telah disetujui oleh " . $_SESSION['username'];
    addNotification($request['user_id'], $title, $message, 'success');
    
    // Commit transaksi
    $pdo->commit();
    
    $_SESSION['success'] = "Permintaan stok #" . $request_id . " berhasil disetujui dan stok telah dikurangi.";
} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = 'Gagal menyetujui permintaan: ' . $e->getMessage();
    error_log('Error in approve_request.php: ' . $e->getMessage());
}

// Redirect kembali ke halaman sebelumnya
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../notifications.php';
header('Location: ' . $referer);
exit();
?>
