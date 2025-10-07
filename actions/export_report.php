<?php
require_once '../config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('HTTP/1.1 403 Forbidden');
    exit('Akses ditolak');
}

// Dapatkan parameter
$type = $_GET['type'] ?? ''; // incoming atau outgoing
$format = $_GET['format'] ?? 'excel'; // excel atau pdf
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;

// Validasi tipe laporan
if (!in_array($type, ['incoming', 'outgoing'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Tipe laporan tidak valid');
}

// Query data berdasarkan tipe laporan
$query = "
    SELECT 
        i.name as item_name,
        i.unit,
        sh.quantity,
        sh.notes,
        u.username as user_name,
        sh.created_at,
        sr.id as request_id
    FROM stock_history sh
    JOIN items i ON sh.item_id = i.id
    JOIN users u ON sh.user_id = u.id
    LEFT JOIN stock_requests sr ON sh.reference_id = sr.id AND sh.type = 'out'
    WHERE sh.type = :stock_type
    AND DATE(sh.created_at) BETWEEN :start_date AND :end_date
";

$params = [
    'stock_type' => $type === 'incoming' ? 'in' : 'out',
    'start_date' => $start_date,
    'end_date' => $end_date
];

if ($item_id > 0) {
    $query .= " AND sh.item_id = :item_id";
    $params['item_id'] = $item_id;
}

$query .= " ORDER BY sh.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Format data untuk export
$export_data = [];
$columns = [
    'Tanggal',
    'Nama Barang',
    'Jumlah',
    'Satuan',
    'Keterangan',
    'Request ID',
    'User'
];

foreach ($transactions as $row) {
    $export_data[] = [
        date('d/m/Y H:i', strtotime($row['created_at'])),
        $row['item_name'],
        $type === 'incoming' ? $row['quantity'] : abs($row['quantity']),
        $row['unit'] ?: 'pcs',
        $row['notes'],
        $row['request_id'] ? '#' . $row['request_id'] : '-',
        $row['user_name']
    ];
}

// Nama file
$filename = 'Laporan_Barang_' . ucfirst($type) . '_' . date('Ymd_His');

if ($format === 'pdf') {
    // Export ke PDF menggunakan library TCPDF
    require_once('../vendor/tecnickcom/tcpdf/tcpdf.php');
    
    // Buat instance PDF
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    
    // Set dokumen
    $pdf->SetCreator('Sistem Stok Gudang');
    $pdf->SetAuthor('Sistem Stok Gudang');
    $pdf->SetTitle('Laporan Barang ' . ucfirst($type));
    
    // Tambah halaman
    $pdf->AddPage();
    
    // Tambah judul
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Laporan Barang ' . ucfirst($type), 0, 1, 'C');
    
    // Tambah informasi filter
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 8, 'Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)), 0, 1);
    $pdf->Cell(0, 8, 'Dicetak pada: ' . date('d/m/Y H:i:s'), 0, 1);
    $pdf->Ln(5);
    
    // Buat tabel
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(200, 220, 255);
    
    // Header tabel
    $header = ['No', 'Tanggal', 'Nama Barang', 'Jumlah', 'Satuan', 'Keterangan', 'Request ID', 'User'];
    $w = [10, 30, 50, 20, 20, 50, 25, 40];
    
    for($i = 0; $i < count($header); $i++) {
        $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C', 1);
    }
    $pdf->Ln();
    
    // Isi tabel
    $pdf->SetFont('helvetica', '', 9);
    $fill = false;
    $no = 1;
    
    foreach ($export_data as $row) {
        $pdf->Cell($w[0], 6, $no++, 'LR', 0, 'C', $fill);
        $pdf->Cell($w[1], 6, $row[0], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[2], 6, $row[1], 'LR', 0, 'L', $fill);
        $pdf->Cell($w[3], 6, number_format($row[2]), 'LR', 0, 'R', $fill);
        $pdf->Cell($w[4], 6, $row[3], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[5], 6, $row[4], 'LR', 0, 'L', $fill);
        $pdf->Cell($w[6], 6, $row[5], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[7], 6, $row[6], 'LR', 0, 'L', $fill);
        $pdf->Ln();
        $fill = !$fill;
    }
    
    // Tutup tabel
    $pdf->Cell(array_sum($w), 0, '', 'T');
    
    // Output PDF
    $pdf->Output($filename . '.pdf', 'D');
    
} else {
    // Export ke Excel (format CSV)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Tambah BOM untuk Excel
    fputs($output, "\xEF\xBB\xBF");
    
    // Header
    fputcsv($output, ['No', 'Tanggal', 'Nama Barang', 'Jumlah', 'Satuan', 'Keterangan', 'Request ID', 'User'], ';');
    
    // Data
    $no = 1;
    foreach ($export_data as $row) {
        fputcsv($output, array_merge([$no++], $row), ';');
    }
    
    fclose($output);
}

exit();
