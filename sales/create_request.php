<?php
require_once '../config.php';

// Pastikan user sudah login dan memiliki role 'sales' atau 'admin'
if (!isLoggedIn() || ($_SESSION['user_role'] !== 'sales' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    $customer_name = trim($_POST['customer_name']);
    
    try {
        // Validasi data
        if ($quantity <= 0) {
            throw new Exception("Jumlah tidak valid");
        }
        
        // Cek stok tersedia
        $stmt = $pdo->prepare("SELECT quantity FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            throw new Exception("Barang tidak ditemukan");
        }
        
        if ($item['quantity'] < $quantity) {
            throw new Exception("Stok tidak mencukupi. Stok tersedia: " . $item['quantity']);
        }
        
        // Simpan permintaan
        $stmt = $pdo->prepare("
            INSERT INTO sales_requests 
            (user_id, item_id, quantity, customer_name, status, request_date) 
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$user_id, $item_id, $quantity, $customer_name]);
        
        $_SESSION['success'] = "Permintaan berhasil dibuat dan menunggu persetujuan admin.";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal membuat permintaan: " . $e->getMessage();
    }
}

header('Location: index.php');
exit();
