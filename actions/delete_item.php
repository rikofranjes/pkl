<?php
require_once '../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $delete_password_input = $_POST['delete_password'] ?? '';

    // Ambil sandi hapus yang benar dari database
    $stmt_pass = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'delete_password'");
    $correct_password = $stmt_pass ? $stmt_pass->fetchColumn() : false;

    if (!$correct_password) {
        $_SESSION['error'] = 'Sistem belum memiliki sandi hapus. Silakan hubungi administrator.';
    } elseif (empty($delete_password_input)) {
        $_SESSION['error'] = 'Sandi hapus harus diisi!';
    } elseif ($delete_password_input !== $correct_password) {
        $_SESSION['error'] = 'Sandi hapus salah!';
    } elseif ($item_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // Hapus history stok terlebih dahulu (karena foreign key)
            $stmt_history = $pdo->prepare("DELETE FROM stock_history WHERE item_id = ?");
            $stmt_history->execute([$item_id]);
            
            // Hapus item
            $stmt_item = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt_item->execute([$item_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = 'Barang berhasil dihapus!';
        } catch (Exception $e) {
            $pdo->rollback();
            $_SESSION['error'] = 'Gagal menghapus barang: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'ID barang tidak valid!';
    }
} else {
    // Jika ada yang mencoba mengakses file ini secara langsung
    $_SESSION['error'] = 'Akses tidak diizinkan.';
}

header('Location: ../index.php');
exit();
?>
