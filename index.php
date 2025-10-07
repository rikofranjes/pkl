<?php
require_once 'config.php';
requireLogin(); // Pastikan pengguna sudah login

// Redirect based on user role
if (isAdmin()) {
    // Admin view - show all items and statistics
    $stmt = $pdo->query("
        SELECT i.*, c.name as category_name 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        ORDER BY i.name ASC
    ");
    $items = $stmt->fetchAll();
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    
} elseif (isRegularUser() || isSales()) {
    // Regular user or sales view - show their stock requests
    $stmt = $pdo->prepare("
        SELECT sr.*, 
               u.username as requester_name,
               COUNT(sri.id) as item_count,
               SUM(sri.quantity) as total_quantity
        FROM stock_requests sr
        JOIN users u ON sr.user_id = u.id
        LEFT JOIN stock_request_items sri ON sr.id = sri.request_id
        WHERE sr.user_id = ?
        GROUP BY sr.id
        ORDER BY sr.request_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $requests = $stmt->fetchAll();
}

require_once 'header.php';
?>

<div class="container-fluid px-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <?php if (isAdmin()): ?>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" id="quickActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bolt me-1"></i> Aksi Cepat
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="quickActionsDropdown">
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addItemModal">
                            <i class="fas fa-plus-circle me-2"></i>Tambah Barang Baru
                        </a></li>
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#reduceStockModal">
                            <i class="fas fa-minus-circle me-2"></i>Kurangi Stok
                        </a></li>
                        <li><a class="dropdown-item" href="categories.php">
                            <i class="fas fa-tags me-2"></i>Kelola Kategori
                        </a></li>
                        <li><a class="dropdown-item" href="reports_incoming.php">
                            <i class="fas fa-file-import me-2"></i>Laporan Masuk
                        </a></li>
                        <li><a class="dropdown-item" href="reports_outgoing.php">
                            <i class="fas fa-file-export me-2"></i>Laporan Keluar
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="export.php">
                            <i class="fas fa-file-excel me-2 text-success"></i>Export Excel
                        </a></li>
                    </ul>
                </div>
                <?php endif; ?>
                <div class="ms-auto text-muted">
                    <i class="far fa-calendar-alt me-1"></i>
                    <?= date('d/m/Y') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <div><?= htmlspecialchars($_SESSION['success']) ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <div><?= htmlspecialchars($_SESSION['error']) ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isAdmin()): ?>
    <!-- Admin Dashboard -->
    <div class="row g-4 mb-4">
        <!-- Total Items Card -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-boxes text-primary fa-lg"></i>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary">Total</span>
                    </div>
                    <h3 class="mb-1 fw-bold"><?= number_format(count($items)) ?></h3>
                    <p class="text-muted mb-0">Jenis Barang</p>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-primary" style="width: 75%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categories Card -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-tags text-success fa-lg"></i>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success">Kategori</span>
                    </div>
                    <h3 class="mb-1 fw-bold"><?= number_format(count($categories)) ?></h3>
                    <p class="text-muted mb-0">Total Kategori</p>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-success" style="width: 60%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Stock Card -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-info bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-dolly-flatbed text-info fa-lg"></i>
                        </div>
                        <span class="badge bg-info bg-opacity-10 text-info">Stok</span>
                    </div>
                    <h3 class="mb-1 fw-bold"><?= number_format(array_sum(array_column($items, 'quantity'))) ?></h3>
                    <p class="text-muted mb-0">Total Stok Tersedia</p>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-info" style="width: 85%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Card -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-warning bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-exclamation-triangle text-warning fa-lg"></i>
                        </div>
                        <span class="badge bg-warning bg-opacity-10 text-warning">Perhatian</span>
                    </div>
                    <?php $low_stock = count(array_filter($items, function($item) { return $item['quantity'] <= 5; })); ?>
                    <h3 class="mb-1 fw-bold"><?= number_format($low_stock) ?></h3>
                    <p class="text-muted mb-0">Stok Hampir Habis</p>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-warning" style="width: <?= min($low_stock * 10, 100) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->

    <!-- Tabel Barang -->
    <!-- Daftar Barang untuk Admin -->
    <!-- Inventory Overview -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold text-primary">
                <i class="fas fa-boxes me-2"></i>Ringkasan Inventaris
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="itemsTable" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Pemasok</th>
                            <th>Barcode</th>
                            <th>Jumlah</th>
                            <th>Tgl Ditambahkan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rowNumber = 1; foreach ($items as $item): ?>
                            <tr>
                                <td><?= $rowNumber++ ?></td>
                                <td><?= htmlspecialchars($item['name']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($item['category_name'] ?? 'N/A') ?></span></td>
                                <td><?= htmlspecialchars($item['supplier_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($item['barcode'] ?? 'N/A') ?></td>
                                <td>
                                    <?php if ($item['quantity'] <= 5): ?>
                                        <span class="badge bg-danger"><?= $item['quantity'] ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?= $item['quantity'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($item['date_added'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif (isRegularUser() || isSales()): ?>
<!-- Tampilan untuk User Biasa/Sales -->
<div class="container mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Daftar Permintaan Barang</h5>
            <a href="request_stock.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Buat Permintaan Baru
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($requests)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> Belum ada permintaan barang.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No. Referensi</th>
                                <th>Tanggal</th>
                                <th>Jumlah Item</th>
                                <th>Total Barang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): 
                                $statusClass = [
                                    'pending' => 'warning',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'completed' => 'primary'
                                ][$request['status']] ?? 'secondary';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($request['reference_number']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($request['request_date'])) ?></td>
                                <td><?= $request['item_count'] ?></td>
                                <td><?= $request['total_quantity'] ?></td>
                                <td>
                                    <span class="badge bg-<?= $statusClass ?>">
                                        <?= ucfirst($request['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_request.php?id=<?= $request['id'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> Lihat
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Semua Modal di sini -->

<!-- Modal Tambah Barang -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Barang Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="actions/add_item.php" method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Barang</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="category_id">
                                <option value="" selected>Pilih Kategori...</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Pemasok</label>
                            <input type="text" class="form-control" name="supplier_name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Barcode</label>
                            <input type="text" class="form-control" name="barcode">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Awal</label>
                        <input type="number" class="form-control" name="quantity" required min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Ditambahkan</label>
                        <input type="date" class="form-control" name="date_added" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Stok -->
<div class="modal fade" id="addStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-arrow-up me-2"></i>Tambah Stok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="actions/add_stock.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Barang</label>
                        <select class="form-select" name="item_id" required>
                            <option value="">Pilih...</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['name']) ?> (Stok: <?= $item['quantity'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Ditambah</label>
                        <input type="number" class="form-control" name="quantity" required min="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kurangi Stok -->
<div class="modal fade" id="reduceStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-arrow-down me-2"></i>Kurangi Stok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="actions/reduce_stock.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Barang</label>
                        <select class="form-select" name="item_id" required>
                            <option value="">Pilih...</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['name']) ?> (Stok: <?= $item['quantity'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Dikurangi</label>
                        <input type="number" class="form-control" name="quantity" required min="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Edit -->
<div class="modal fade" id="editPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="actions/edit_item.php" method="GET">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key text-warning me-2"></i>Konfirmasi Edit Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Untuk melanjutkan proses edit, silakan masukkan sandi terlebih dahulu.</p>
                    <input type="hidden" id="confirm_edit_item_id" name="id">
                    <div class="mb-3">
                        <label for="confirm_edit_password" class="form-label">Sandi</label>
                        <input type="password" class="form-control" id="confirm_edit_password" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Lanjutkan Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="actions/delete_item.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle text-danger me-2"></i>Konfirmasi Hapus Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Untuk melanjutkan, masukkan sandi hapus. Tindakan ini tidak dapat dibatalkan.</p>
                    <input type="hidden" id="delete_item_id" name="id">
                    <div class="mb-3">
                        <label for="delete_password" class="form-label">Sandi Hapus</label>
                        <input type="password" class="form-control" id="delete_password" name="delete_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>
    
<script>
    $(document).ready(function() {
        $('#itemsTable').DataTable({
            "order": [[1, "asc"]],
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
            },
            "columnDefs": [
                { "orderable": false, "targets": [0, 5] },
                { "className": "text-nowrap", "targets": [0, 5] }
            ]
        });
        
        // Handle search input
        $('#searchInventory').on('keyup', function() {
            table.search(this.value).draw();
        });
    });

    function confirmEditPassword(id) {
        document.getElementById('confirm_edit_item_id').value = id;
        var passwordModal = new bootstrap.Modal(document.getElementById('editPasswordModal'));
        passwordModal.show();
    }

    function deleteItem(id) {
        document.getElementById('delete_item_id').value = id;
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteItemModal'));
        deleteModal.show();
    }
</script>

<?php include 'footer.php'; ?>
