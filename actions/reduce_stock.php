<?php
require_once '../config.php';
requireLogin();

if ($_POST) {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $notes = $_POST['notes'] ?? '';
    
    if ($item_id && $quantity > 0) {
        try {
            $pdo->beginTransaction();
            
            // Cek stok saat ini
            $stmt = $pdo->prepare("SELECT quantity, name FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch();
            
            if (!$item) {
                throw new Exception('Barang tidak ditemukan!');
            }
            
            if ($item['quantity'] < $quantity) {
                throw new Exception('Stok tidak mencukupi! Stok saat ini: ' . $item['quantity']);
            }
            
            // Update item quantity
            $stmt = $pdo->prepare("UPDATE items SET quantity = quantity - ? WHERE id = ?");
            $stmt->execute([$quantity, $item_id]);
            
            // Insert stock history
            $stmt = $pdo->prepare("INSERT INTO stock_history (item_id, type, quantity, notes, user_id) VALUES (?, 'out', ?, ?, ?)");
            $stmt->execute([$item_id, $quantity, $notes, $_SESSION['user_id']]);
            
            $pdo->commit();
            
            $_SESSION['success'] = 'Stok berhasil dikurangi!';
        } catch (Exception $e) {
            $pdo->rollback();
            $_SESSION['error'] = 'Gagal mengurangi stok: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data tidak valid!';
    }
}

header('Location: ../index.php');
exit();
?>
