<?php
require_once 'config.php';

// Ensure user is logged in
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login first.';
    header('Location: login.php');
    exit();
}

// Validate request ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Invalid request ID.';
    header('Location: index.php');
    exit();
}

$request_id = (int)$_GET['id'];

try {
    $pdo->beginTransaction();
    
    // Get request data for validation
    $stmt = $pdo->prepare("
        SELECT * FROM stock_requests 
        WHERE id = ? AND user_id = ? AND status = 'pending'
        FOR UPDATE
    ");
    $stmt->execute([$request_id, $_SESSION['user_id']]);
    $request = $stmt->fetch();
    
    if (!$request) {
        throw new Exception('Request not found or cannot be canceled.');
    }
    
    // Update request status to canceled
    $stmt = $pdo->prepare("
        UPDATE stock_requests 
        SET status = 'rejected', 
            processed_date = NOW(),
            notes = CONCAT(COALESCE(notes, ''), '\nCanceled by user on ', NOW())
        WHERE id = ?
    ");
    $stmt->execute([$request_id]);
    
    // Log the cancellation
    $stmt = $pdo->prepare("
        INSERT INTO stock_history 
        (item_id, user_id, quantity, type, reference_id, notes, created_at)
        SELECT 
            sri.item_id, 
            ?, 
            sri.quantity, 
            'cancel', 
            ?, 
            'Request canceled by user',
            NOW()
        FROM stock_request_items sri
        WHERE sri.request_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $request_id, $request_id]);
    
    $pdo->commit();
    
    $_SESSION['success'] = 'Request has been canceled successfully.';
    
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Failed to cancel request: ' . $e->getMessage();
}

header('Location: index.php');
exit();
?>
