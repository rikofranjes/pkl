<?php
require_once '../config.php';
requireLogin();

$filename = 'Riwayat_Stok_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fputs($output, "\xEF\xBB\xBF"); // BOM for UTF-8

fputcsv($output, [
    'No',
    'Tanggal',
    'Nama Barang',
    'Tipe Transaksi',
    'Jumlah',
    'Catatan',
    'User'
], ';');

try {
    $stmt = $pdo->query("
        SELECT 
            sh.created_at,
            i.name as item_name,
            sh.type,
            sh.quantity,
            sh.notes,
            u.username
        FROM stock_history sh
        JOIN items i ON sh.item_id = i.id
        JOIN users u ON sh.user_id = u.id
        ORDER BY sh.created_at DESC
    ");

    $rowNumber = 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $rowNumber++,
            date('d/m/Y H:i:s', strtotime($row['created_at'])),
            $row['item_name'],
            $row['type'] == 'in' ? 'Stok Masuk' : 'Stok Keluar',
            $row['quantity'],
            $row['notes'],
            $row['username']
        ], ';');
    }
} catch (Exception $e) {
    die('Gagal mengambil data riwayat: ' . $e->getMessage());
}

fclose($output);
exit();
?>
