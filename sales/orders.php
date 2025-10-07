<?php
require_once '../config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

// Hanya user dengan role 'sales' yang bisa mengakses
if ($_SESSION['user_role'] !== 'sales') {
    $_SESSION['error'] = 'Anda tidak memiliki izin untuk mengakses halaman ini. Hanya untuk sales.';
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build the query
$query = "
    SELECT sr.*, 
           u.username as requester_name,
           COUNT(sri.id) as item_count,
           SUM(sri.quantity) as total_quantity
    FROM stock_requests sr
    JOIN users u ON sr.user_id = u.id
    LEFT JOIN stock_request_items sri ON sr.id = sri.request_id
    WHERE sr.user_id = ?
";

$params = [$user_id];

// Add status filter
if ($status !== 'all') {
    $query .= " AND sr.status = ?";
    $params[] = $status;
}

// Add search filter
if (!empty($search)) {
    $query .= " AND (
        sr.customer_name LIKE ? OR 
        sr.notes LIKE ? OR
        sr.id = ?
    )";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $search; // For exact ID match
}

// Group and order
$query .= " GROUP BY sr.id ORDER BY sr.request_date DESC";

// Prepare and execute
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Get status counts for filter
$statusCounts = [
    'all' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'completed' => 0
];

$countStmt = $pdo->prepare("
    SELECT status, COUNT(*) as count 
    FROM stock_requests 
    WHERE user_id = ? 
    GROUP BY status
");
$countStmt->execute([$user_id]);

while ($row = $countStmt->fetch()) {
    $statusCounts[$row['status']] = $row['count'];
}

$statusCounts['all'] = array_sum($statusCounts);

include '../header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-clipboard-list"></i> Daftar Permintaan Stok</h2>
        <a href="request_stock.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Permintaan Baru
        </a>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Cari pelanggan, catatan, atau ID..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="btn-group" role="group">
                        <a href="?status=all" class="btn btn-outline-secondary <?php echo $status === 'all' ? 'active' : ''; ?>">
                            Semua <span class="badge bg-secondary"><?php echo $statusCounts['all']; ?></span>
                        </a>
                        <a href="?status=pending" class="btn btn-outline-warning <?php echo $status === 'pending' ? 'active' : ''; ?>">
                            Pending <span class="badge bg-warning"><?php echo $statusCounts['pending']; ?></span>
                        </a>
                        <a href="?status=approved" class="btn btn-outline-primary <?php echo $status === 'approved' ? 'active' : ''; ?>">
                            Disetujui <span class="badge bg-primary"><?php echo $statusCounts['approved']; ?></span>
                        </a>
                        <a href="?status=completed" class="btn btn-outline-success <?php echo $status === 'completed' ? 'active' : ''; ?>">
                            Selesai <span class="badge bg-success"><?php echo $statusCounts['completed']; ?></span>
                        </a>
                        <a href="?status=rejected" class="btn btn-outline-danger <?php echo $status === 'rejected' ? 'active' : ''; ?>">
                            Ditolak <span class="badge bg-danger"><?php echo $statusCounts['rejected']; ?></span>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Requests Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Jumlah Barang</th>
                        <th>Total Qty</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requests) > 0): ?>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td>#<?php echo str_pad($request['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($request['request_date'])); ?></td>
                                <td><?php echo htmlspecialchars($request['customer_name']); ?></td>
                                <td><?php echo $request['item_count']; ?> item</td>
                                <td><?php echo $request['total_quantity']; ?></td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'warning',
                                        'approved' => 'primary',
                                        'completed' => 'success',
                                        'rejected' => 'danger'
                                    ][$request['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass; ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_request.php?id=<?php echo $request['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" 
                                       title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($request['status'] === 'pending'): ?>
                                        <a href="edit_request.php?id=<?php echo $request['id']; ?>" 
                                           class="btn btn-sm btn-outline-secondary" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger cancel-request" 
                                                data-id="<?php echo $request['id']; ?>"
                                                title="Batalkan">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                    <p class="mb-0">Tidak ada permintaan yang ditemukan</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
            <div class="modal-body">
                <p>Apakah Anda yakin ingin membatalkan permintaan ini?</p>
                <form id="cancelForm" method="POST" action="cancel_request.php">
                    <input type="hidden" name="request_id" id="cancelRequestId">
                    <div class="mb-3">
                        <label for="cancelReason" class="form-label">Alasan Pembatalan</label>
                        <textarea class="form-control" id="cancelReason" name="reason" rows="3" required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" form="cancelForm" class="btn btn-danger">Batalkan Permintaan</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cancel request button handler
    document.querySelectorAll('.cancel-request').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.dataset.id;
            document.getElementById('cancelRequestId').value = requestId;
            
            const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
            modal.show();
        });
    });
    
    // Auto-resize textarea in modal
    const textarea = document.getElementById('cancelReason');
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    }
});
</script>

<?php include '../footer.php'; ?>
