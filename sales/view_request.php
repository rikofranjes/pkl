<?php
require_once '../config.php';

// Ensure user is logged in and has sales role
if (!isLoggedIn() || $_SESSION['user_role'] !== 'sales') {
    header('Location: ../login.php');
    exit();
}

$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

try {
    // Get request details
    $stmt = $pdo->prepare("
        SELECT sr.*, 
               u1.username as requester_name,
               u2.username as processor_name
        FROM stock_requests sr
        JOIN users u1 ON sr.user_id = u1.id
        LEFT JOIN users u2 ON sr.processed_by = u2.id
        WHERE sr.id = ? AND sr.user_id = ?
    ");
    $stmt->execute([$request_id, $user_id]);
    $request = $stmt->fetch();
    
    if (!$request) {
        throw new Exception("Permintaan tidak ditemukan atau Anda tidak memiliki akses");
    }
    
    // Get request items
    $stmt = $pdo->prepare("
        SELECT sri.*, i.name as item_name, i.barcode
        FROM stock_request_items sri
        JOIN items i ON sri.item_id = i.id
        WHERE sri.request_id = ?
    ");
    $stmt->execute([$request_id]);
    $items = $stmt->fetchAll();
    
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: orders.php');
    exit();
}

// Format status badge
$statusClass = [
    'pending' => 'warning',
    'approved' => 'primary',
    'completed' => 'success',
    'rejected' => 'danger'
][$request['status']] ?? 'secondary';

$statusLabel = ucfirst($request['status']);

include '../header.php';
?>

<div class="container mt-4">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="orders.php">Daftar Permintaan</a></li>
            <li class="breadcrumb-item active">Detail Permintaan #<?php echo str_pad($request_id, 5, '0', STR_PAD_LEFT); ?></li>
        </ol>
    </nav>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Detail Permintaan</h5>
            <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr>
                            <th style="width: 150px;">ID Permintaan</th>
                            <td>#<?php echo str_pad($request_id, 5, '0', STR_PAD_LEFT); ?></td>
                        </tr>
                        <tr>
                            <th>Tanggal Permintaan</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($request['request_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>
                                <span class="badge bg-<?php echo $statusClass; ?>">
                                    <?php echo $statusLabel; ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Diajukan Oleh</th>
                            <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr>
                            <th style="width: 150px;">Nama Pelanggan</th>
                            <td><?php echo htmlspecialchars($request['customer_name']); ?></td>
                        </tr>
                        <?php if (!empty($request['customer_phone'])): ?>
                        <tr>
                            <th>Telepon</th>
                            <td><?php echo htmlspecialchars($request['customer_phone']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($request['customer_address'])): ?>
                        <tr>
                            <th>Alamat</th>
                            <td><?php echo nl2br(htmlspecialchars($request['customer_address'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($request['notes'])): ?>
            <div class="alert alert-light">
                <strong>Catatan:</strong>
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($request['notes'])); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if ($request['status'] === 'rejected' && !empty($request['processed_date'])): ?>
            <div class="alert alert-danger">
                <strong>Ditolak pada:</strong> 
                <?php echo date('d/m/Y H:i', strtotime($request['processed_date'])); ?>
                <?php if (!empty($request['processor_name'])): ?>
                    oleh <?php echo htmlspecialchars($request['processor_name']); ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Daftar Barang</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Barcode</th>
                        <th>Nama Barang</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-end">Stok Tersedia</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items) > 0): ?>
                        <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo !empty($item['barcode']) ? htmlspecialchars($item['barcode']) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td class="text-end"><?php echo number_format($item['quantity']); ?></td>
                                <td class="text-end"><?php echo number_format($item['available_stock']); ?></td>
                                <td>
                                    <?php
                                    $itemStatus = 'Tersedia';
                                    $itemStatusClass = 'success';
                                    
                                    if ($item['quantity'] > $item['available_stock']) {
                                        $itemStatus = 'Stok Kurang';
                                        $itemStatusClass = 'warning';
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $itemStatusClass; ?>">
                                        <?php echo $itemStatus; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <div class="text-muted">Tidak ada barang dalam permintaan ini</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="d-flex justify-content-between">
        <a href="orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        
        <?php if ($request['status'] === 'pending'): ?>
        <div>
            <a href="edit_request.php?id=<?php echo $request_id; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit
            </a>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                <i class="fas fa-times"></i> Batalkan
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancel Request Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Batalkan Permintaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="cancel_request.php">
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin membatalkan permintaan ini?</p>
                    <div class="mb-3">
                        <label for="cancelReason" class="form-label">Alasan Pembatalan</label>
                        <textarea class="form-control" id="cancelReason" name="reason" rows="3" required></textarea>
                    </div>
                    <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Batalkan Permintaan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
