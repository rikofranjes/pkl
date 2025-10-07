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
            
            // Update item quantity
            $stmt = $pdo->prepare("UPDATE items SET quantity = quantity + ? WHERE id = ?");
            $stmt->execute([$quantity, $item_id]);
            
            // Insert stock history
            $stmt = $pdo->prepare("INSERT INTO stock_history (item_id, type, quantity, notes, user_id) VALUES (?, 'in', ?, ?, ?)");
            $stmt->execute([$item_id, $quantity, $notes, $_SESSION['user_id']]);
            
            $pdo->commit();
            
            $_SESSION['success'] = 'Stok berhasil ditambahkan!';
        } catch (Exception $e) {
            $pdo->rollback();
            $_SESSION['error'] = 'Gagal menambahkan stok: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data tidak valid!';
    }
}

header('Location: ../index.php');
exit();
?>
