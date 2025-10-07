<?php
// Fungsi untuk menampilkan waktu yang telah berlalu
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    // Hitung minggu secara manual
    $weeks = floor($diff->d / 7);
    $days = $diff->d % 7;

    $string = [];
    
    // Tambahkan komponen waktu ke array jika lebih dari 0
    if ($diff->y > 0) $string[] = $diff->y . ' tahun';
    if ($diff->m > 0) $string[] = $diff->m . ' bulan';
    if ($weeks > 0) $string[] = $weeks . ' minggu';
    if ($days > 0) $string[] = $days . ' hari';
    if ($diff->h > 0) $string[] = $diff->h . ' jam';
    if ($diff->i > 0) $string[] = $diff->i . ' menit';
    if ($diff->s > 0 && empty($string)) $string[] = $diff->s . ' detik';

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru saja';
}

// Fungsi untuk memeriksa apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk memeriksa apakah user adalah admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Fungsi untuk memeriksa apakah user adalah user biasa
function isRegularUser() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

// Fungsi untuk redirect jika belum login
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

// Fungsi untuk logout
function logout() {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Fungsi untuk mendapatkan role user
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Fungsi untuk mengecek apakah user adalah sales
function isSales() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'sales';
}

// Fungsi untuk menambahkan notifikasi
function addNotification($user_id, $title, $message, $type = 'info', $related_id = null, $related_type = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications 
            (user_id, title, message, type, related_id, related_type, is_read, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
        
        ");
        $result = $stmt->execute([$user_id, $title, $message, $type, $related_id, $related_type]);
        
        // Log untuk debugging
        if ($result) {
            error_log("Notifikasi berhasil ditambahkan - User ID: $user_id, Title: $title, Related ID: $related_id");
        } else {
            $error = $stmt->errorInfo();
            error_log("Gagal menambahkan notifikasi: " . print_r($error, true));
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Error adding notification: " . $e->getMessage());
        return false;
    }
}

// Fungsi untuk mendapatkan notifikasi user
function getUserNotifications($user_id, $limit = 10) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        
        ");
        $stmt->execute([$user_id, $limit]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

// Fungsi untuk menandai notifikasi sebagai sudah dibaca
function markNotificationAsRead($notification_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND user_id = ?
        
        ");
        return $stmt->execute([$notification_id, $user_id]);
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

// Fungsi untuk redirect berdasarkan role
function redirectBasedOnRole() {
    if (!isLoggedIn()) return;
    
    $role = $_SESSION['user_role'] ?? '';
    $current_page = basename($_SERVER['PHP_SELF']);
    
    // Jika admin mengakses halaman sales/user atau sebaliknya
    if (($role === 'admin' && (strpos($current_page, 'sales/') === 0 || $current_page === 'request_stock.php')) ||
        (($role === 'sales' || $role === 'user') && ($current_page === 'categories.php' || $current_page === 'reports.php'))) {
        header('Location: index.php');
        exit();
    }
}
