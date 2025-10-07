<?php
require_once '../config.php';
requireLogin();

if (isset($_GET['id'])) {
    $item_id = (int)$_GET['id'];
    
    if ($item_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if ($item) {
            header('Content-Type: application/json');
            echo json_encode($item);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Item not found']);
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
