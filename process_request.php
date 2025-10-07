<?php
require_once 'config.php';

// Pastikan user adalah admin
if (!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin yang dapat memproses permintaan.';
    header('Location: index.php');
    exit();
}

// Validasi input
if (!isset($_POST['request_id']) || !is_numeric($_POST['request_id']) || !isset($_POST['action'])) {
    $_SESSION['error'] = 'Permintaan tidak valid.';
    header('Location: notifications.php');
    exit();
}

$request_id = (int)$_POST['request_id'];
$action = $_POST['action'];
$admin_id = $_SESSION['user_id'];

try {
    // Mulai transaksi
    $pdo->beginTransaction();

    // Dapatkan detail permintaan
    $stmt = $pdo->prepare("
        SELECT sr.*, u.username as requester_name
        FROM stock_requests sr
        JOIN users u ON sr.user_id = u.id
        WHERE sr.id = ? AND sr.status = 'pending'
        FOR UPDATE
    ");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();

    if (!$request) {
        throw new Exception('Permintaan tidak ditemukan atau sudah diproses.');
    }

    // Proses berdasarkan aksi
    if ($action === 'approve') {
        // 1. Dapatkan detail item permintaan
        $stmt = $pdo->prepare("
            SELECT sri.*, i.name as item_name, i.quantity as current_stock, 
                   COALESCE(NULLIF(i.unit, ''), 'pcs') as unit
            FROM stock_request_items sri
            JOIN items i ON sri.item_id = i.id
            WHERE sri.request_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$request_id]);
        $items = $stmt->fetchAll();

        if (empty($items)) {
            throw new Exception('Tidak ada item dalam permintaan ini.');
        }

        // 2. Validasi stok tersedia
        foreach ($items as $item) {
            if ($item['current_stock'] < $item['quantity']) {
                throw new Exception('Stok tidak mencukupi untuk item: ' . $item['item_name'] . 
                                 ' (Tersedia: ' . $item['current_stock'] . ' ' . $item['unit'] . 
                                 ', Diminta: ' . $item['quantity'] . ' ' . $item['unit'] . ')');
            }
        }

        // 3. Kurangi stok untuk setiap item
        foreach ($items as $item) {
            // Kurangi stok
            $stmt = $pdo->prepare("
                UPDATE items 
                SET quantity = quantity - ? 
                WHERE id = ? AND quantity >= ?
            ");
            $stmt->execute([$item['quantity'], $item['item_id'], $item['quantity']]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Gagal memperbarui stok untuk item: ' . $item['item_name']);
            }
            
            // Dapatkan stok saat ini setelah pengurangan
            $current_stock = $pdo->query("SELECT quantity FROM items WHERE id = " . $item['item_id'])->fetchColumn();
            
            // Catat dalam riwayat stok
            $stmt = $pdo->prepare("
                INSERT INTO stock_history 
                (item_id, user_id, quantity, type, reference_id, notes, created_at, current_stock)
                VALUES (?, ?, ?, 'out', ?, ?, NOW(), ?)
            
        }

        // 4. Update status permintaan
        $stmt = $pdo->prepare("
            UPDATE stock_requests 
            SET status = 'approved', 
                processed_by = ?, 
                processed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$admin_id, $request_id]);

        // 5. Kirim notifikasi ke sales
        $title = "Permintaan Stok Disetujui";
        $message = "Permintaan stok #" . $request_id . " telah disetujui.";
        addNotification($request['user_id'], $title, $message, 'success', $request_id, 'stock_request');

        $_SESSION['success'] = "Permintaan stok #" . $request_id . " berhasil disetujui dan stok telah dikurangi.";

    } elseif ($action === 'reject') {
        $reject_reason = $_POST['reject_reason'] ?? 'Tidak ada alasan yang diberikan';
        
        // Update status permintaan
        $stmt = $pdo->prepare("
            UPDATE stock_requests 
            SET status = 'rejected', 
                processed_by = ?, 
                processed_at = NOW(),
                notes = CONCAT(IFNULL(notes, ''), ' Alasan penolakan: ', ?)
            WHERE id = ?
        
        $stmt->execute([$admin_id, $reject_reason, $request_id]);

        // Kirim notifikasi ke sales
        $title = "Permintaan Stok Ditolak";
        $message = "Permintaan stok #" . $request_id . " ditolak. Alasan: " . $reject_reason;
        addNotification($request['user_id'], $title, $message, 'danger', $request_id, 'stock_request');

        $_SESSION['success'] = "Permintaan stok #" . $request_id . " telah ditolak.";
    } else {
        throw new Exception('Aksi tidak valid.');
    }

    // Commit transaksi
    $pdo->commit();

} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = 'Gagal memproses permintaan: ' . $e->getMessage();
}

// Kembali ke halaman sebelumnya
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'notifications.php'));
exit();
