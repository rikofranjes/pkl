<?php
require_once '../config.php';

// Ensure user is logged in and has sales role
if (!isLoggedIn() || $_SESSION['user_role'] !== 'sales') {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = (int)$_POST['request_id'];
    $reason = trim($_POST['reason']);
    $user_id = $_SESSION['user_id'];
    
    try {
        // Verify the request belongs to the user and is pending
        $stmt = $pdo->prepare("
            SELECT id FROM stock_requests 
            WHERE id = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$request_id, $user_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Permintaan tidak valid atau sudah diproses");
        }
        
        // Update request status to rejected
        $stmt = $pdo->prepare("
            UPDATE stock_requests 
            SET status = 'rejected', 
                notes = CONCAT(IFNULL(notes, ''), '\\n[Dibatalkan oleh sales] ', ?),
                processed_date = NOW(),
                processed_by = ?
            WHERE id = ?
        ");
        $stmt->execute([$reason, $user_id, $request_id]);
        
        $_SESSION['success'] = "Permintaan #$request_id berhasil dibatalkan.";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal membatalkan permintaan: " . $e->getMessage();
    }
}

header('Location: orders.php');
