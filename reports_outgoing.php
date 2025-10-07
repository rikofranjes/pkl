<?php
require_once 'config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Set judul halaman
$page_title = "Laporan Barang Keluar";
include 'header.php';

// Default filter: 30 hari terakhir
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;

// Query untuk mendapatkan data barang keluar
$query = "
    SELECT 
        sh.id,
        i.name as item_name,
        i.unit,
        sh.quantity,
        sh.notes,
        u.username as processed_by,
        sr.customer_name,
        sh.created_at,
        sr.id as request_id
    FROM stock_history sh
    JOIN items i ON sh.item_id = i.id
    JOIN users u ON sh.user_id = u.id
    LEFT JOIN stock_requests sr ON sh.reference_id = sr.id AND sh.type = 'out'
    WHERE sh.type = 'out'
    AND DATE(sh.created_at) BETWEEN :start_date AND :end_date
";

$params = [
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

// Query untuk dropdown item
$items = $pdo->query("SELECT id, name FROM items ORDER BY name")->fetchAll();
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fas fa-arrow-up"></i> Laporan Barang Keluar</h4>
            <div>
                <a href="actions/export_report.php?type=outgoing&start_date=<?= $start_date ?>&end_date=<?= $end_date ?><?= $item_id > 0 ? '&item_id=' . $item_id : '' ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
            </div>
        </div>
        <div class="card-body">
            <!-- Filter Form -->
            <form method="get" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Barang</label>
                        <select name="item_id" class="form-select">
                            <option value="0">Semua Barang</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?= $item['id'] ?>" <?= $item_id == $item['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($item['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>

            <!-- Tabel Laporan -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="reportTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th class="text-end">Jumlah</th>
                            <th>Satuan</th>
                            <th>Keterangan</th>
                            <th>Peminta</th>
                            <th>Request ID</th>
                            <th>Diproses Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="8" class="text-center">Tidak ada data</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $row): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($row['item_name']) ?></td>
                                    <td class="text-end"><?= number_format(abs($row['quantity'])) ?></td>
                                    <td><?= $row['unit'] ?: 'pcs' ?></td>
                                    <td><?= htmlspecialchars($row['notes']) ?></td>
                                    <td><?= htmlspecialchars($row['customer_name'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($row['request_id']): ?>
                                            <a href="view_request.php?id=<?= $row['request_id'] ?>">#<?= $row['request_id'] ?></a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['processed_by']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    
    // Redirect ke halaman export
    window.location.href = `actions/export_report.php?type=outgoing&format=${format}&${params.toString()}`;
}

document.addEventListener('DOMContentLoaded', function() {
    // Update link export saat form filter diubah
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams();
        
        for (const [key, value] of formData.entries()) {
            if (value) params.append(key, value);
        }
        
        window.location.href = `?${params.toString()}`;
    });
});
</script>

<?php include 'footer.php'; ?>
