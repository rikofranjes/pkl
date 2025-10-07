<?php
require_once 'config.php';
requireLogin();

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = 'User tidak ditemukan!';
    header('Location: index.php');
    exit();
}

// Handle form submission
// Handle user profile update
if (isset($_POST['update_profile'])) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validate input
    if (!$username || !$email) {
        $errors[] = 'Username dan email harus diisi!';
    }
    
    // Check if username/email already exists (excluding current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    $stmt->execute([$username, $email, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        $errors[] = 'Username atau email sudah digunakan oleh user lain!';
    }
    
    // If changing password
    if ($new_password) {
        if (!$current_password) {
            $errors[] = 'Password saat ini harus diisi untuk mengubah password!';
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = 'Password saat ini salah!';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter!';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Konfirmasi password baru tidak sama!';
        }
    }
    
    if (empty($errors)) {
        try {
            if ($new_password) {
                // Update with new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$username, $email, $hashed_password, $_SESSION['user_id']]);
            } else {
                // Update without changing password
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $email, $_SESSION['user_id']]);
            }
            
            $_SESSION['username'] = $username;
            $_SESSION['success'] = 'Profile berhasil diperbarui!';
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
        } catch (Exception $e) {
            $errors[] = 'Gagal memperbarui profile: ' . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
    }
    // Redirect to avoid form resubmission on profile update
    header('Location: profile.php');
    exit();
}

// Handle admin settings (for admin only)
$registration_code = '';
$delete_password = '';
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') { // Admin user has ID 1
    // Get current registration code
    $stmt_reg_code = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'registration_code'");
    $registration_code = $stmt_reg_code ? $stmt_reg_code->fetchColumn() : '';

    // Get current delete password
    $stmt_del_pass = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'delete_password'");
    $delete_password = $stmt_del_pass ? $stmt_del_pass->fetchColumn() : '';

    // Handle registration code update
    if (isset($_POST['update_reg_code'])) {
        $new_reg_code = $_POST['registration_code'] ?? '';
        if (!empty($new_reg_code)) {
            try {
                $stmt_update = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'registration_code'");
                $stmt_update->execute([$new_reg_code]);
                $_SESSION['success'] = 'Kode registrasi berhasil diperbarui!';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Gagal memperbarui kode registrasi: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = 'Kode registrasi tidak boleh kosong!';
        }
        header('Location: profile.php');
        exit();
    }

    // Handle delete password update
    if (isset($_POST['update_del_pass'])) {
        $new_del_pass = $_POST['delete_password'] ?? '';
        if (!empty($new_del_pass)) {
            try {
                $stmt_update = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'delete_password'");
                $stmt_update->execute([$new_del_pass]);
                $_SESSION['success'] = 'Sandi hapus berhasil diperbarui!';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Gagal memperbarui sandi hapus: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = 'Sandi hapus tidak boleh kosong!';
        }
        header('Location: profile.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Sistem Stok Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 2L2 10V22L16 30L30 22V10L16 2Z" fill="#3498db"/>
                    <path d="M16 2L2 10L16 18L30 10L16 2Z" fill="#2980b9"/>
                    <path d="M16 18V30" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <path d="M16 18L2 10" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <path d="M16 18L30 10" stroke="white" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span class="ms-2">AIMS</span>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>
                    Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>
                </span>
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
                <li class="breadcrumb-item active">Profile</li>
            </ol>
        </nav>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header text-center">
                        <h4 class="mb-0">
                            <i class="fas fa-user-cog me-2"></i>Profile Pengguna
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="profile-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <h5><?= htmlspecialchars($user['username']) ?></h5>
                            <p class="text-muted"><?= htmlspecialchars($user['email']) ?></p>
                            <small class="text-muted">
                                Bergabung sejak: <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                            </small>
                        </div>

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-user me-2"></i>Username
                                        </label>
                                        <input type="text" class="form-control" name="username" 
                                               value="<?= htmlspecialchars($user['username']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-envelope me-2"></i>Email
                                        </label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?= htmlspecialchars($user['email']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">
                            <h6 class="text-muted mb-3">
                                <i class="fas fa-lock me-2"></i>Ubah Password (Opsional)
                            </h6>
                            <p class="text-muted small">Kosongkan jika tidak ingin mengubah password</p>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Password Saat Ini</label>
                                        <input type="password" class="form-control" name="current_password">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Password Baru</label>
                                        <input type="password" class="form-control" name="new_password">
                                        <div class="form-text">Minimal 6 karakter</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Konfirmasi Password Baru</label>
                                        <input type="password" class="form-control" name="confirm_password">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali
                                </a>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User Statistics -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>Statistik Aktivitas
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get user statistics
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM stock_history WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $total_transactions = $stmt->fetch()['total'];

                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM stock_history WHERE user_id = ? AND type = 'in'");
                        $stmt->execute([$_SESSION['user_id']]);
                        $stock_in = $stmt->fetch()['total'];

                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM stock_history WHERE user_id = ? AND type = 'out'");
                        $stmt->execute([$_SESSION['user_id']]);
                        $stock_out = $stmt->fetch()['total'];
                        ?>
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-exchange-alt fa-2x text-primary mb-2"></i>
                                    <h4><?= $total_transactions ?></h4>
                                    <small class="text-muted">Total Transaksi</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-arrow-up fa-2x text-success mb-2"></i>
                                    <h4><?= $stock_in ?></h4>
                                    <small class="text-muted">Stok Masuk</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-arrow-down fa-2x text-warning mb-2"></i>
                                    <h4><?= $stock_out ?></h4>
                                    <small class="text-muted">Stok Keluar</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): // Admin Panel ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-cogs me-2"></i>Panel Admin
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" class="mb-4">
                        <div class="mb-3">
                            <label for="registration_code" class="form-label fw-bold">Kode Registrasi</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="registration_code" name="registration_code" value="<?= htmlspecialchars($registration_code) ?>" required>
                                <button class="btn btn-primary" type="submit" name="update_reg_code">
                                    <i class="fas fa-save me-2"></i>Perbarui Kode
                                </button>
                            </div>
                            <div class="form-text">Kode ini akan digunakan oleh pengguna baru saat mendaftar.</div>
                        </div>
                    </form>

                    <hr>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="delete_password" class="form-label fw-bold">Sandi Hapus Barang</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="delete_password" name="delete_password" value="<?= htmlspecialchars($delete_password) ?>" required>
                                <button class="btn btn-primary" type="submit" name="update_del_pass">
                                    <i class="fas fa-save me-2"></i>Perbarui Sandi
                                </button>
                            </div>
                            <div class="form-text">Sandi ini diperlukan untuk menghapus barang dari daftar stok.</div>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
