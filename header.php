<?php
// File ini akan dipanggil di setiap halaman yang memerlukan otentikasi dan tampilan standar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan config.php dan functions.php dimuat
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Jika kita berada di subfolder (seperti /actions), path ke root perlu disesuaikan
$path_prefix = strpos($_SERVER['REQUEST_URI'], '/actions/') !== false ? '../' : '';

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIMS - Advanced Inventory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #34495e;
            --accent: #3498db;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gray: #95a5a6;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 0.8rem 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary) !important;
            display: flex;
            align-items: center;
        }
        
        .navbar-brand img {
            height: 32px;
            margin-right: 10px;
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.04);
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 1.25rem 1.5rem;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .card-header h5 {
            font-weight: 600;
            color: var(--primary);
            margin: 0;
        }
        
        /* Buttons */
        .btn {
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background-color: var(--accent);
            border: none;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-1px);
        }
        
        /* Stats Cards */
        .stats-card {
            padding: 1.5rem;
            border-radius: 10px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        }
    </style>
    <style>
        /* Action Menu Toggle */
        .navbar-toggler[data-bs-target="#actionMenu"] {
            padding: 0.5rem;
            font-size: 1.25rem;
            color: var(--accent);
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 6px;
            margin-left: 0.5rem;
            transition: all 0.2s;
        }
        
        .navbar-toggler[data-bs-target="#actionMenu"]:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .action-menu-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin: 0.5rem 0;
        }
        
        .action-menu-card .btn {
            text-align: left;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 0.5rem;
            transition: all 0.2s;
        }
        
        .action-menu-card .btn:last-child {
            margin-bottom: 0;
        }
        
        /* Navigation */
        .navbar-nav .nav-link {
            color: var(--secondary) !important;
            font-weight: 500;
            padding: 0.5rem 1rem;
            margin: 0 0.2rem;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--accent) !important;
        }
        
        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 0.5rem;
            margin-top: 0.5rem;
            border: 1px solid rgba(0,0,0,0.05);
        }
    </style>
    
    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <style>
        /* Instagram Style Action Sheet */
        .action-sheet {
            position: fixed;
            bottom: -100%;
            left: 0;
            right: 0;
            background: #f8f9fa;
            border-radius: 25px 25px 0 0;
            box-shadow: 0 -4px 30px rgba(0,0,0,0.15);
            z-index: 1060;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 85vh;
            overflow-y: auto;
            padding: 16px 0 30px;
            -webkit-overflow-scrolling: touch;
        }
        
        .action-sheet.show {
            transform: translateY(-100%);
            bottom: 0;
        }
        
        .action-item {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: #262626;
            text-decoration: none;
            background: white;
            margin: 0 16px 8px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.2s ease;
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        .action-item:active {
            transform: scale(0.98);
            background-color: #f5f5f5;
            transition: transform 0.1s, background-color 0.1s;
        }
        
        .action-sheet-header {
            padding: 16px 20px 12px;
            text-align: center;
            margin-bottom: 8px;
            position: relative;
        }
        
        .action-close {
            position: absolute;
            left: 16px;
            top: 16px;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #8e8e8e;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background-color 0.2s;
        }
        
        .action-close:active {
            background-color: rgba(0,0,0,0.05);
        }
        
        .action-sheet-header h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #262626;
            margin: 0;
        }
        
        .action-sheet-header::after {
            content: '';
            display: block;
            width: 40px;
            height: 4px;
            background: #dbdbdb;
            border-radius: 2px;
            margin: 12px auto 0;
        }
        
        .action-item i {
            width: 24px;
            text-align: center;
            margin-right: 16px;
            font-size: 1.2rem;
            color: #262626;
        }
        
        .action-item span {
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .action-sheet-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1050;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s;
        }
        
        .action-sheet-backdrop.show {
            opacity: 1;
            visibility: visible;
        }
        
        .action-button {
            position: fixed;
            right: 20px;
            bottom: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, #405DE6, #5851DB, #833AB4, #C13584, #E1306C, #FD1D1D);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
            z-index: 1040;
            border: none;
            transition: all 0.3s cubic-bezier(0.25, 1, 0.5, 1);
            border: 2px solid white;
        }
        
        .action-button {
            position: relative;
            overflow: hidden;
        }
        
        .action-button:active {
            transform: scale(0.92);
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        
        .action-button::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            background-image: radial-gradient(circle, #fff 10%, transparent 10.01%);
            background-repeat: no-repeat;
            background-position: 50%;
            transform: scale(10, 10);
            opacity: 0;
            transition: transform 0.5s, opacity 1s;
        }
        
        .action-button:active::after {
            transform: scale(0, 0);
            opacity: 0.3;
            transition: 0s;
        }
        
        @media (min-width: 992px) {
            .action-button, .action-sheet, .action-sheet-backdrop {
                display: none !important;
            }
        }
    </style>
    
    <script>
        // Initialize tooltips and action sheet
        document.addEventListener('DOMContentLoaded', function() {
            // Tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Action Sheet
            const actionButton = document.getElementById('actionButton');
            const actionSheet = document.getElementById('actionSheet');
            const actionBackdrop = document.getElementById('actionBackdrop');
            
            function hideActionSheet() {
                if (actionSheet && actionBackdrop) {
                    actionSheet.classList.remove('show');
                    actionBackdrop.classList.remove('show');
                    document.body.style.overflow = '';
                }
            }
            
            if (actionButton && actionSheet && actionBackdrop) {
                // Show action sheet
                actionButton.addEventListener('click', function() {
                    actionSheet.classList.add('show');
                    actionBackdrop.classList.add('show');
                    document.body.style.overflow = 'hidden';
                });
                
                // Hide action sheet
                actionBackdrop.addEventListener('click', hideActionSheet);
                
                // Close when clicking cancel
                const cancelBtn = document.querySelector('.action-cancel');
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', hideActionSheet);
                }
            }
            
            // Make hideActionSheet available globally
            window.hideActionSheet = hideActionSheet;
        });
    </script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light py-3">
        <div class="container px-4">
            <a class="navbar-brand me-5" href="<?= $path_prefix ?>index.php">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 2L2 10V22L16 30L30 22V10L16 2Z" fill="#3498db"/>
                    <path d="M16 2L2 10L16 18L30 10L16 2Z" fill="#2980b9"/>
                    <path d="M16 18V30" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <path d="M16 18L2 10" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <path d="M16 18L30 10" stroke="white" stroke-width="2" stroke-linecap="round"/>
                </svg>
                AIMS
            </a>
            
            <!-- Notifikasi dihapus sesuai permintaan -->
            <button class="navbar-toggler me-3" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <?php if (isAdmin()): ?>
            <button class="navbar-toggler d-lg-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#actionMenu" aria-controls="actionMenu" aria-expanded="false" aria-label="Toggle actions">
                <i class="fas fa-ellipsis-v"></i>
            </button>
            <?php endif; ?>
            
            <div class="collapse navbar-collapse mt-3 mt-lg-0" id="navbarNav">
                <!-- Action Menu (Visible on mobile for Admin only) -->
                <?php if (isAdmin()): ?>
                <div class="collapse d-lg-none mb-3" id="actionMenu">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <h6 class="text-muted mb-3 fw-bold">Aksi Cepat</h6>
                            <div class="d-grid gap-2">
                                <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                    <i class="fas fa-plus-circle me-2"></i>Tambah Barang Baru
                                </a>
                                <a href="categories.php" class="btn btn-outline-primary">
                                    <i class="fas fa-tags me-2"></i>Kelola Kategori
                                </a>
                                <a href="reports_incoming.php" class="btn btn-outline-primary">
                                    <i class="fas fa-file-import me-2"></i>Laporan Masuk
                                </a>
                                <a href="reports_outgoing.php" class="btn btn-outline-primary">
                                    <i class="fas fa-file-export me-2"></i>Laporan Keluar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>" href="<?= $path_prefix ?>index.php">
                            <i class="fas fa-home me-1"></i> Beranda
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'reports.php' ? 'active' : '' ?>" href="<?= $path_prefix ?>reports.php">
                            <i class="fas fa-chart-line me-1"></i> Laporan
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($current_page, ['notifications.php', 'view_request.php']) ? 'active' : '' ?>" href="<?= $path_prefix ?>notifications.php">
                            <i class="fas fa-tasks me-1"></i> Kelola Permintaan
                            <?php 
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM stock_requests WHERE status = 'pending'");
                            $pending_count = $stmt->fetch()['count'];
                            if ($pending_count > 0): 
                            ?>
                            <span class="position-relative badge rounded-pill bg-danger" style="font-size: 0.7em; padding: 0.15em 0.4em; top: -1px;">
                                <?= $pending_count ?>
                            </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (isRegularUser()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'request_stock.php' ? 'active' : '' ?>" href="<?= $path_prefix ?>request_stock.php">
                            <i class="fas fa-cart-plus me-1"></i> Permintaan Barang
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= $path_prefix ?>profile.php"><i class="fas fa-user-edit me-2"></i> Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= $path_prefix ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Instagram Style Action Menu -->
    <button id="actionButton" class="action-button d-lg-none">
        <i class="fas fa-plus"></i>
    </button>
    
    <!-- Action Sheet -->
    <div id="actionSheet" class="action-sheet">
        <div class="action-sheet-header">
            <button type="button" class="action-close" onclick="hideActionSheet()">
                <i class="fas fa-times"></i>
            </button>
            <h5>Pilih Aksi</h5>
        </div>
        <div class="action-sheet-body">
            <a href="#" class="action-item" data-bs-toggle="modal" data-bs-target="#addItemModal" onclick="hideActionSheet()">
                <i class="fas fa-plus-circle"></i>
                <span>Tambah Barang Baru</span>
            </a>
            <a href="categories.php" class="action-item" onclick="hideActionSheet()">
                <i class="fas fa-tags"></i>
                <span>Kelola Kategori</span>
            </a>
            <a href="reports_incoming.php" class="action-item" onclick="hideActionSheet()">
                <i class="fas fa-file-import"></i>
                <span>Laporan Masuk</span>
            </a>
            <a href="reports_outgoing.php" class="action-item" onclick="hideActionSheet()">
                <i class="fas fa-file-export"></i>
                <span>Laporan Keluar</span>
            </a>
        </div>
    </div>
    
    <!-- Backdrop -->
    <div id="actionBackdrop" class="action-sheet-backdrop"></div>
    
    <!-- Modal untuk menolak permintaan -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tolak Permintaan Stok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="rejectForm" method="post" action="actions/reject_request.php">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="rejectRequestId">
                        <div class="mb-3">
                            <label for="rejectionReason" class="form-label">Alasan Penolakan</label>
                            <textarea class="form-control" id="rejectionReason" name="reason" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak Permintaan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    // Tangani klik tombol tolak
    document.querySelectorAll('.reject-btn').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            document.getElementById('rejectRequestId').value = requestId;
            const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
            modal.show();
        });
    });
    
    // Reset form saat modal ditutup
    document.getElementById('rejectModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('rejectionReason').value = '';
    });
    
    // Handle form submission
    document.getElementById('rejectForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch(this.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Refresh halaman setelah berhasil menolak
                window.location.reload();
            } else {
                alert('Gagal menolak permintaan: ' + (data.message || 'Terjadi kesalahan'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengirim permintaan');
        });
    });
    </script>
