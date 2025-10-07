<?php
require_once 'config.php';

// Pastikan user sudah login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Hanya sales dan user biasa yang bisa mengakses
if (!isSales() && !isRegularUser()) {
    $_SESSION['error'] = 'Akses ditolak. Hanya untuk sales dan user biasa.';
    header('Location: index.php');
    exit();
}

// Redirect based on role
redirectBasedOnRole();

$error = '';
$success = '';

// Cek apakah kolom unit ada di tabel items
$columnCheck = $pdo->query("SHOW COLUMNS FROM items LIKE 'unit'")->fetch();
$hasUnitColumn = ($columnCheck !== false);

// Ambil daftar barang yang tersedia beserta kategorinya
if ($hasUnitColumn) {
    $stmt = $pdo->query("
        SELECT 
            i.*, 
            c.name as category_name,
            CONCAT(i.name, ' (', COALESCE(NULLIF(i.unit, ''), 'pcs'), ')') as display_name
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        WHERE i.quantity > 0 
        ORDER BY c.name, i.name
    ");
} else {
    $stmt = $pdo->query("
        SELECT 
            i.*, 
            c.name as category_name,
            CONCAT(i.name, ' (pcs)') as display_name
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        WHERE i.quantity > 0 
        ORDER BY c.name, i.name
    ");
}
$items = $stmt->fetchAll();

// Generate nomor referensi
$reference_number = 'REQ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

// Proses form permintaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'], $_POST['quantity'], $_POST['customer_name'])) {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    $customer_name = trim($_POST['customer_name']);
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    $user_id = $_SESSION['user_id'];
    
    // Debug: Tampilkan data yang akan diproses
    error_log("Processing request - Item ID: $item_id, Qty: $quantity, Customer: $customer_name, User ID: $user_id");
    
    try {
        // Mulai transaksi
        $pdo->beginTransaction();
        
        // 1. Dapatkan detail item
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            throw new Exception('Item tidak ditemukan');
        }
        
        // 2. Cek stok tersedia
        if ($item['quantity'] < $quantity) {
            throw new Exception('Stok tidak mencukupi. Stok tersedia: ' . $item['quantity']);
        }
        
        // 3. Simpan data permintaan
        $stmt = $pdo->prepare("
            INSERT INTO stock_requests 
            (user_id, customer_name, notes, reference_number, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$user_id, $customer_name, $notes, $reference_number]);
        $request_id = $pdo->lastInsertId();
        
        error_log("New request created with ID: " . $request_id);
        
        // 4. Simpan detail item yang diminta
        $stmt = $pdo->prepare("
            INSERT INTO stock_request_items 
            (request_id, item_id, quantity, available_stock)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$request_id, $item_id, $quantity, $item['quantity']]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal menyimpan detail permintaan');
        }
        
        // 5. Dapatkan daftar admin untuk notifikasi
        $adminStmt = $pdo->query("SELECT id, username FROM users WHERE role = 'admin'");
        $adminCount = 0;
        
        // Dapatkan detail item untuk notifikasi
        $itemStmt = $pdo->prepare("SELECT name, unit FROM items WHERE id = ?");
        $itemStmt->execute([$item_id]);
        $item = $itemStmt->fetch();
        
        if (!$item) {
            throw new Exception("Item dengan ID $item_id tidak ditemukan");
        }
        
        $unit = !empty($item['unit']) ? $item['unit'] : 'pcs';
        $itemName = $item['name'];
        
        while ($admin = $adminStmt->fetch()) {
            $message = "Permintaan stok baru dari: " . htmlspecialchars($_SESSION['username']) . "\n" .
                     "Item: $itemName\n" .
                     "Jumlah: $quantity $unit\n" .
                     "Pelanggan: " . htmlspecialchars($customer_name) . "\n" .
                     "Catatan: " . (!empty($notes) ? $notes : '-') . "\n\n" .
                     "Silakan tinjau permintaan ini di sistem.";
            
            $success = addNotification(
                $admin['id'],
                "🔔 Permintaan Stok Baru #$request_id",
                $message,
                'warning',
                $request_id,
                'stock_request'
            );
            
            if ($success) {
                $adminCount++;
                error_log("Notifikasi terkirim ke admin ID: " . $admin['id']);
            } else {
                error_log("Gagal mengirim notifikasi ke admin ID: " . $admin['id']);
                $error = $pdo->errorInfo();
                error_log("SQL Error: " . print_r($error, true));
            }
        }
        
        // 6. Commit transaksi jika semua berhasil
        $pdo->commit();
        
        // 7. Set pesan sukses
        $_SESSION['success'] = "Permintaan stok berhasil dibuat dengan nomor referensi: $reference_number";
        
        // 8. Redirect ke halaman yang sesuai
        if (isSales()) {
            header('Location: sales/orders.php');
        } else {
            header('Location: index.php');
        }
        exit();
        
    } catch (Exception $e) {
        // Rollback transaksi jika terjadi error
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // Set pesan error
        $error = "Terjadi kesalahan: " . $e->getMessage();
        error_log("Error in request_stock.php: " . $e->getMessage());
        
        // Simpan input form ke session untuk ditampilkan kembali
        $_SESSION['form_data'] = [
            'item_id' => $item_id ?? null,
            'quantity' => $quantity ?? null,
            'customer_name' => $customer_name ?? '',
            'notes' => $notes ?? ''
        ];
        // Set pesan error
        $_SESSION['error'] = $error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Pengurangan Stok - Sistem Stok Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-minus-circle"></i> Permintaan Pengurangan Stok</h2>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Form Permintaan Barang</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="reference_number" class="form-label">Nomor Referensi</label>
                            <input type="text" class="form-control" id="reference_number" value="<?php echo htmlspecialchars($reference_number); ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <?php
                            // Get the current user's name
                            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user = $stmt->fetch();
                            $username = $user ? $user['username'] : '';
                            ?>
                            <label for="customer_name" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($username); ?>" required readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="item_id" class="form-label">Pilih Barang <span class="text-danger">*</span></label>
                        <select class="form-select" id="item_id" name="item_id" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php 
                            $current_category = '';
                            foreach ($items as $item): 
                                if ($item['category_name'] !== $current_category) {
                                    if ($current_category !== '') echo '</optgroup>';
                                    echo '<optgroup label="' . htmlspecialchars($item['category_name'] ?: 'Tanpa Kategori') . '">';
                                    $current_category = $item['category_name'];
                                }
                            ?>
                                <option value="<?php echo $item['id']; ?>" data-stock="<?php echo $item['quantity']; ?>">
                                    <?php echo htmlspecialchars($item['name']); ?> (Stok: <?php echo $item['quantity']; ?>)
                                </option>
                            <?php endforeach; 
                            if ($current_category !== '') echo '</optgroup>';
                            ?>
                        </select>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                            <small class="form-text text-muted">Stok tersedia: <span id="available-stock">0</span></small>
                        </div>
                        <div class="col-md-6">
                            <label for="unit" class="form-label">Satuan</label>
                            <input type="text" class="form-control" id="unit" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Catatan (Opsional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-secondary me-md-2">Reset</button>
                        <button type="submit" class="btn btn-primary">Simpan Permintaan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const itemSelect = document.getElementById('item_id');
        const quantityInput = document.getElementById('quantity');
        const availableStockSpan = document.getElementById('available-stock');
        const unitInput = document.getElementById('unit');
        
        // Update available stock and unit when item changes
        itemSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const stock = selectedOption.getAttribute('data-stock') || 0;
                const unit = selectedOption.text.match(/\(([^)]+)\)/)?.[1]?.trim() || '';
                
                availableStockSpan.textContent = stock;
                unitInput.value = unit;
                quantityInput.max = stock;
                
                if (parseInt(quantityInput.value) > parseInt(stock)) {
                    quantityInput.value = stock;
                }
            } else {
                availableStockSpan.textContent = '0';
                unitInput.value = '';
                quantityInput.value = '';
                quantityInput.removeAttribute('max');
            }
        });
        
        // Validate quantity on input
        quantityInput.addEventListener('input', function() {
            const max = parseInt(this.max) || Infinity;
            if (parseInt(this.value) > max) {
                this.value = max;
            }
        });
        
        // Trigger change event on page load if item is selected
        if (itemSelect.value) {
            itemSelect.dispatchEvent(new Event('change'));
        }
    });
    </script>
    <?php include 'footer.php'; ?>
</body>
</html>
