<?php
require_once '../config.php';
requireLogin();

if (isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    
    if ($category_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $category = $stmt->fetch();
        
        if ($category) {
            header('Content-Type: application/json');
            echo json_encode($category);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Category not found']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid ID']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'ID required']);
}
?>
