<?php
require_once 'config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Pastikan ada ID permintaan yang valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'ID permintaan tidak valid.';
    header('Location: index.php');
    exit();
}

$request_id = (int)$_GET['id'];

// Ambil data permintaan
$stmt = $pdo->prepare("
    SELECT sr.*, u.username as requester_name
    FROM stock_requests sr
    JOIN users u ON sr.user_id = u.id
    WHERE sr.id = ? AND (sr.user_id = ? OR ? = 'admin')
");
$stmt->execute([$request_id, $_SESSION['user_id'], $_SESSION['user_role']]);
$request = $stmt->fetch();

if (!$request) {
    $_SESSION['error'] = 'Permintaan tidak ditemukan atau Anda tidak memiliki akses.';
    header('Location: index.php');
    exit();
}

// Cek apakah kolom unit ada di tabel items
$columnCheck = $pdo->query("SHOW COLUMNS FROM items LIKE 'unit'")->fetch();
$hasUnitColumn = ($columnCheck !== false);

// Ambil detail item permintaan
if ($hasUnitColumn) {
    $stmt = $pdo->prepare("
        SELECT 
            sri.*, 
            i.name as item_name, 
            COALESCE(NULLIF(i.unit, ''), 'pcs') as unit, 
            i.quantity as current_stock
        FROM stock_request_items sri
        JOIN items i ON sri.item_id = i.id
        WHERE sri.request_id = ?
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT 
            sri.*, 
            i.name as item_name, 
            'pcs' as unit, 
            i.quantity as current_stock
        FROM stock_request_items sri
        JOIN items i ON sri.item_id = i.id
        WHERE sri.request_id = ?
    ");
}
$stmt->execute([$request_id]);
$items = $stmt->fetchAll();

$page_title = 'Detail Permintaan #' . $request['reference_number'];
require_once 'header.php';
?>

<div class="container mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
            <li class="breadcrumb-item"><a href="index.php">Daftar Permintaan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Detail Permintaan</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-clipboard-list me-2"></i>Detail Permintaan</h2>
        <div>
            <a href="index.php" class="btn btn-outline-secondary me-2">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <?php if ($request['status'] === 'pending' && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_id'] === $request['user_id'])): ?>
                <a href="cancel_request.php?id=<?= $request['id'] ?>" class="btn btn-outline-danger" 
                   onclick="return confirm('Apakah Anda yakin ingin membatalkan permintaan ini?')">
                    <i class="fas fa-times me-1"></i> Batalkan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Informasi Permintaan -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Informasi Permintaan</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 40%;">No. Referensi</th>
                            <td><?= htmlspecialchars($request['reference_number']) ?></td>
                        </tr>
                        <tr>
                            <th>Tanggal Permintaan</th>
                            <td><?= date('d/m/Y H:i', strtotime($request['request_date'])) ?></td>
                        </tr>
                        <tr>
                            <th>Pelanggan</th>
                            <td><?= htmlspecialchars($request['customer_name']) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 40%;">Status</th>
                            <td>
                                <?php
                                $statusClass = [
                                    'pending' => 'warning',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'completed' => 'primary'
                                ][$request['status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $statusClass ?>">
                                    <?= ucfirst($request['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Dibuat Oleh</th>
                            <td><?= htmlspecialchars($request['requester_name']) ?></td>
                        </tr>
                        <?php if (!empty($request['processed_date'])): ?>
                        <tr>
                            <th>Tanggal Diproses</th>
                            <td><?= date('d/m/Y H:i', strtotime($request['processed_date'])) ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($request['notes'])): ?>
            <div class="mt-3">
                <h6>Catatan:</h6>
                <div class="border rounded p-3 bg-light">
                    <?= nl2br(htmlspecialchars($request['notes'])) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Daftar Barang -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Daftar Barang</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Barang</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Stok Tersedia</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($item['item_name']) ?></td>
                            <td class="text-end">
                                <?= number_format($item['quantity']) ?> 
                                <?= !empty($item['unit']) ? htmlspecialchars($item['unit']) : 'pcs' ?>
                            </td>
                            <td class="text-end">
                                <?= number_format($item['current_stock']) ?> 
                                <?= !empty($item['unit']) ? htmlspecialchars($item['unit']) : 'pcs' ?>
                            </td>
                            <td>
                                <?php if (!empty($item['notes'])): ?>
                                    <?= nl2br(htmlspecialchars($item['notes'])) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tombol Aksi untuk Admin -->
    <?php if (isAdmin() && $request['status'] === 'pending'): ?>
    <div class="mt-4 d-flex justify-content-end gap-2">
        <form action="process_request.php" method="post" class="d-inline">
            <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
            <input type="hidden" name="action" value="reject">
            <button type="submit" class="btn btn-danger" 
                   onclick="return confirm('Apakah Anda yakin ingin menolak permintaan ini?')">
                <i class="fas fa-times me-1"></i> Tolak
            </button>
        </form>
        <form action="process_request.php" method="post" class="d-inline">
            <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-success" 
                   onclick="return confirm('Apakah Anda yakin menyetujui permintaan ini?')">
                <i class="fas fa-check me-1"></i> Setujui
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
