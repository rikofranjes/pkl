<?php
require_once '../config.php';
requireLogin();

if (isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    
    if ($category_id > 0) {
        try {
            // Cek apakah masih ada barang yang menggunakan kategori ini
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM items WHERE category_id = ?");
            $stmt->execute([$category_id]);
            $item_count = $stmt->fetch()['count'];
            
            if ($item_count > 0) {
                $_SESSION['error'] = 'Tidak dapat menghapus kategori yang masih digunakan oleh ' . $item_count . ' barang!';
            } else {
                // Hapus kategori
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$category_id]);
                
                $_SESSION['success'] = 'Kategori berhasil dihapus!';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal menghapus kategori: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'ID kategori tidak valid!';
    }
}

header('Location: ../categories.php');
exit();
?>
