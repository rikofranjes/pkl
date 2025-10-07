<?php
require_once 'config.php';
requireLogin();

$filename = 'Daftar_Barang_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fputs($output, "\xEF\xBB\xBF"); // BOM for UTF-8 to support special characters

// Set column headers
fputcsv($output, [
    'Nama Barang',
    'Kategori',
    'Nama Pemasok',
    'Barcode',
    'Jumlah',
    'Tanggal Ditambahkan',
    'Deskripsi'
], ';');

// Fetch data and write to CSV
try {
    $stmt = $pdo->query("
        SELECT i.name, c.name as category_name, i.supplier_name, i.barcode, i.quantity, i.date_added, i.description
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        ORDER BY i.name ASC
    ");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['name'],
            $row['category_name'] ?? 'N/A',
            $row['supplier_name'],
            $row['barcode'],
            $row['quantity'],
            date('d/m/Y', strtotime($row['date_added'])),
            $row['description']
        ], ';');
    }
} catch (Exception $e) {
    // Optionally, you can log the error or handle it gracefully
    die('Gagal mengambil data barang: ' . $e->getMessage());
}

fclose($output);
exit();
?>
