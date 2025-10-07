<?php
require_once 'config.php';
requireLogin();

// Get stock history with item and user information
$stmt = $pdo->query("
    SELECT sh.*, i.name as item_name, u.username, i.quantity as current_stock
    FROM stock_history sh
    LEFT JOIN items i ON sh.item_id = i.id
    LEFT JOIN users u ON sh.user_id = u.id
    ORDER BY sh.created_at DESC
    LIMIT 100
");
$history = $stmt->fetchAll();

// Get summary statistics
$stats = [
    'total_transactions' => $pdo->query("SELECT COUNT(*) as count FROM stock_history")->fetch()['count'],
    'stock_in' => $pdo->query("SELECT COUNT(*) as count FROM stock_history WHERE type = 'in'")->fetch()['count'],
    'stock_out' => $pdo->query("SELECT COUNT(*) as count FROM stock_history WHERE type = 'out'")->fetch()['count'],
    'total_items' => $pdo->query("SELECT COUNT(*) as count FROM items")->fetch()['count']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Sistem Stok Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .badge-in {
            background-color: #28a745;
        }
        .badge-out {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-warehouse me-2"></i>
                Sistem Stok Gudang
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>
                    Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>
                </span>
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user-cog me-1"></i>Profile
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Laporan & Riwayat</li>
            </ol>
        </nav>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-exchange-alt fa-2x mb-2"></i>
                        <h4><?= $stats['total_transactions'] ?></h4>
                        <p class="mb-0">Total Transaksi</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-arrow-up fa-2x mb-2"></i>
                        <h4><?= $stats['stock_in'] ?></h4>
                        <p class="mb-0">Stok Masuk</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-arrow-down fa-2x mb-2"></i>
                        <h4><?= $stats['stock_out'] ?></h4>
                        <p class="mb-0">Stok Keluar</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-boxes fa-2x mb-2"></i>
                        <h4><?= $stats['total_items'] ?></h4>
                        <p class="mb-0">Total Barang</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock History Table -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>Riwayat Perubahan Stok
                    </h5>
                    <a href="actions/export_history.php" class="btn btn-sm btn-light">
                        <i class="fas fa-file-excel me-2"></i>Export ke Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="historyTable" class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Stok Saat Ini</th>
                                <th>User</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $record): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($record['created_at'])) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($record['item_name'] ?? 'Barang Dihapus') ?></strong>
                                </td>
                                <td>
                                    <?php if ($record['type'] === 'in'): ?>
                                        <span class="badge badge-in">
                                            <i class="fas fa-arrow-up me-1"></i>Masuk
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-out">
                                            <i class="fas fa-arrow-down me-1"></i>Keluar
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= $record['quantity'] ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $record['current_stock'] ?? 'N/A' ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($record['username'] ?? 'Unknown') ?></small>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($record['notes'] ?: '-') ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($history)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Belum ada riwayat transaksi</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Back Button -->
        <div class="row mt-4">
            <div class="col-12">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Home
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#historyTable').DataTable({
                order: [[0, 'desc']], // Sort by date descending
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
        });
    </script>
</body>
</html>
