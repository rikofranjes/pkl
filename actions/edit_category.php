<?php
require_once '../config.php';
requireLogin();

if ($_POST) {
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if ($category_id && $name) {
        try {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description, $category_id]);
            
            $_SESSION['success'] = 'Kategori berhasil diperbarui!';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal memperbarui kategori: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data tidak lengkap!';
    }
}

header('Location: ../categories.php');
exit();
?>
