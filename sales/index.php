<?php
require_once '../config.php';

// Pastikan user sudah login dan memiliki role 'sales' atau 'admin'
if (!isLoggedIn() || ($_SESSION['user_role'] !== 'sales' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../login.php');
    exit();
}

$success = $error = '';
$user_id = $_SESSION['user_id'];

// Ambil daftar permintaan penjualan
$stmt = $pdo->prepare("
    SELECT sr.*, i.name as item_name, u.username as requester_name 
    FROM sales_requests sr
    JOIN items i ON sr.item_id = i.id
    JOIN users u ON sr.user_id = u.id
    WHERE sr.user_id = ?
    ORDER BY sr.request_date DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();

// Ambil daftar item yang tersedia
$items = $pdo->query("SELECT id, name, quantity FROM items WHERE quantity > 0 ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Sales - Sistem Stok Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../header.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-shopping-cart"></i> Dashboard Sales</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- Form Permintaan Barang Baru -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Buat Permintaan Barang</h5>
            </div>
            <div class="card-body">
                <form action="create_request.php" method="post">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="item_id" class="form-label">Pilih Barang</label>
                                <select class="form-select" id="item_id" name="item_id" required>
                                    <option value="">-- Pilih Barang --</option>
                                    <?php foreach ($items as $item): ?>
                                        <option value="<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['name']); ?> 
                                            (Stok: <?php echo $item['quantity']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Jumlah</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="customer_name" class="form-label">Nama Pelanggan</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Buat Permintaan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Daftar Permintaan -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Riwayat Permintaan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Pelanggan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($requests) > 0): ?>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($request['request_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($request['item_name']); ?></td>
                                        <td><?php echo $request['quantity']; ?></td>
                                        <td><?php echo htmlspecialchars($request['customer_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $request['status'] === 'approved' ? 'success' : 
                                                    ($request['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($request['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <a href="cancel_request.php?id=<?php echo $request['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Batalkan permintaan ini?')">
                                                    <i class="fas fa-times"></i> Batalkan
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Belum ada permintaan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
