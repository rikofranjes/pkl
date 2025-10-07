<?php
require_once '../config.php';
requireLogin();

if ($_POST) {
        $name = $_POST['name'] ?? '';
    $name = ucwords(strtolower($name)); // Otomatis ubah ke Huruf Awal Besar
    $quantity = (int)($_POST['quantity'] ?? 0);
    $category_id = $_POST['category_id'] ?? null;
    $supplier_name = $_POST['supplier_name'] ?? '';
    $barcode = $_POST['barcode'] ?? '';
    $date_added = $_POST['date_added'] ?? date('Y-m-d');
    $description = $_POST['description'] ?? '';
    
    if ($name && $date_added) {
        try {
            $pdo->beginTransaction();
            
            // Insert item
            $stmt = $pdo->prepare("INSERT INTO items (name, quantity, category_id, supplier_name, barcode, date_added, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $quantity, $category_id ?: null, $supplier_name ?: null, $barcode ?: null, $date_added, $description]);
            
            $item_id = $pdo->lastInsertId();
            
            // Insert stock history jika ada quantity awal
            if ($quantity > 0) {
                $stmt = $pdo->prepare("INSERT INTO stock_history (item_id, type, quantity, notes, user_id) VALUES (?, 'in', ?, ?, ?)");
                $stmt->execute([$item_id, $quantity, 'Stok awal barang', $_SESSION['user_id']]);
            }
            
            $pdo->commit();
            
            $_SESSION['success'] = 'Barang berhasil ditambahkan!';
        } catch (Exception $e) {
            $pdo->rollback();
            $_SESSION['error'] = 'Gagal menambahkan barang: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data tidak lengkap!';
    }
}

header('Location: ../index.php');
exit();
?>
