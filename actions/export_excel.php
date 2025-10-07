<?php
// Load the database configuration and login check
require_once '../config.php';
requireLogin();

// Set headers to download file rather than displayed
$filename = 'Data_Stok_Barang_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add BOM to fix UTF-8 in Excel
fputs($output, "\xEF\xBB\xBF");

// Output the column headings
fputcsv($output, [
    'No',
    'Nama Barang',
    'Kategori',
    'Supplier',
    'Barcode',
    'Jumlah',
    'Tanggal Ditambahkan',
    'Deskripsi'
], ';');

// Fetch the data from the database
try {
    $stmt = $pdo->query("
        SELECT 
            i.id,
            i.name,
            c.name as category_name,
            i.supplier_name,
            i.barcode,
            i.quantity,
            i.date_added,
            i.description
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        ORDER BY i.name ASC
    ");

    // Loop over the rows, outputting them to the CSV file
    $rowNumber = 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $rowNumber++,
            $row['name'],
            $row['category_name'] ?? 'Tidak ada',
            $row['supplier_name'] ?? 'Tidak ada',
            $row['barcode'] ?? 'Tidak ada',
            $row['quantity'],
            $row['date_added'],
            $row['description']
        ], ';');
    }
} catch (Exception $e) {
    // In a real-world scenario, you'd want to log this error.
    die('Gagal mengambil data untuk ekspor: ' . $e->getMessage());
}

fclose($output);
exit();
?>
