<?php
require_once 'config.php';

// Hanya admin yang bisa akses
if (!isAdmin()) {
    die('Akses ditolak. Hanya admin yang dapat mengakses halaman ini.');
}

echo "<h2>Test Persetujuan Permintaan Stok</h2>";

// Cari permintaan pending terbaru
$stmt = $pdo->query("
    SELECT sr.id, sr.reference_number, u.username as requester, sr.created_at
    FROM stock_requests sr
    JOIN users u ON sr.user_id = u.id
    WHERE sr.status = 'pending'
    ORDER BY sr.created_at DESC
    LIMIT 1
");

$request = $stmt->fetch();

if (!$request) {
    die("<p>Tidak ada permintaan pending yang ditemukan.</p>");
}

echo "<p>Menemukan permintaan pending:</p>";
echo "<ul>";
echo "<li>ID: " . htmlspecialchars($request['id']) . "</li>";
echo "<li>Referensi: " . htmlspecialchars($request['reference_number']) . "</li>";
echo "<li>Pemohon: " . htmlspecialchars($request['requester']) . "</li>";
echo "<li>Tanggal: " . htmlspecialchars($request['created_at']) . "</li>";
echo "</ul>";

// Tampilkan item dalam permintaan
$stmt = $pdo->prepare("
    SELECT sri.*, i.name as item_name, i.quantity as current_stock
    FROM stock_request_items sri
    JOIN items i ON sri.item_id = i.id
    WHERE sri.request_id = ?
");
$stmt->execute([$request['id']]);
$items = $stmt->fetchAll();

echo "<h3>Item dalam permintaan:</h3>";
echo "<table class='table table-bordered'>";
echo "<tr><th>Item</th><th>Jumlah Diminta</th><th>Stok Tersedia</th></tr>";

foreach ($items as $item) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['item_name']) . "</td>";
    echo "<td>" . (int)$item['quantity'] . "</td>";
    echo "<td>" . (int)$item['current_stock'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Tombol untuk approve
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // 1. Update status permintaan
        $stmt = $pdo->prepare("
            UPDATE stock_requests 
            SET status = 'approved', 
                processed_by = ?, 
                processed_at = NOW() 
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->execute([$_SESSION['user_id'], $request['id']]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal memperbarui status permintaan. Mungkin permintaan sudah diproses.');
        }
        
        // 2. Kurangi stok untuk setiap item
        foreach ($items as $item) {
            // Kurangi stok
            $stmt = $pdo->prepare("
                UPDATE items 
                SET quantity = quantity - ? 
                WHERE id = ? AND quantity >= ?
            ");
            $stmt->execute([$item['quantity'], $item['item_id'], $item['quantity']]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Stok tidak mencukupi untuk item: ' . $item['item_name']);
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
                $item['quantity'],
                $request['id'],
                'Permintaan disetujui #' . $request['id']
            ]);
        }
        
        $pdo->commit();
        echo "<div class='alert alert-success'>Permintaan berhasil disetujui!</div>";
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
} else {
    echo "<form method='post'>";
    echo "<button type='submit' class='btn btn-success'>Setujui Permintaan Ini</button>";
    echo "</form>";
}
?>

<style>
.alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
.alert-success { background-color: #d4edda; color: #155724; }
.alert-danger { background-color: #f8d7da; color: #721c24; }
</style>
