<?php
require_once '../config.php';

// Pastikan user sudah login dan memiliki role 'sales'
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $customer_name = trim($_POST['customer_name']);
    $notes = trim($_POST['notes']);
    
    try {
        $pdo->beginTransaction();
        
        // Create stock request
        $stmt = $pdo->prepare("
            INSERT INTO stock_requests 
            (user_id, customer_name, notes, status, request_date)
            VALUES (?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$user_id, $customer_name, $notes]);
        $request_id = $pdo->lastInsertId();
        
        // Process items
        if (isset($_POST['item_id']) && is_array($_POST['item_id'])) {
            foreach ($_POST['item_id'] as $index => $item_id) {
                if (empty($item_id)) continue;
                
                $item_id = (int)$item_id;
                $quantity = (int)$_POST['quantity'][$index];
                
                if ($quantity <= 0) continue;
                
                // Check available stock
                $stmt = $pdo->prepare("
                    SELECT i.id, i.name, i.quantity as available
                    FROM items i 
                    WHERE i.id = ?
                ");
                $stmt->execute([$item_id]);
                $item = $stmt->fetch();
                
                if (!$item) {
                    throw new Exception("Barang tidak ditemukan");
                }
                
                // Add request item
                $stmt = $pdo->prepare("
                    INSERT INTO stock_request_items 
                    (request_id, item_id, quantity, available_stock)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $request_id, 
                    $item_id, 
                    $quantity, 
                    $item['available']
                ]);
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = "Permintaan stok #$request_id berhasil dibuat.";
        header('Location: orders.php');
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal membuat permintaan: " . $e->getMessage();
    }
}

// Get available items
$items = $pdo->query("SELECT id, name, quantity, barcode FROM items WHERE quantity > 0 ORDER BY name")->fetchAll();

include '../header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8">
            <h2><i class="fas fa-clipboard-list"></i> Permintaan Pengurangan Stok</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="orders.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Pesanan
            </a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <div class="card mt-3">
        <div class="card-body">
            <form id="stockRequestForm" method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text" name="customer_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal</label>
                        <input type="text" class="form-control" value="<?php echo date('d/m/Y H:i'); ?>" disabled>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
                
                <h5 class="mt-4">Daftar Barang</h5>
                <div id="itemsContainer">
                    <div class="row item-row mb-2">
                        <div class="col-md-5">
                            <select name="item_id[]" class="form-select item-select" required>
                                <option value="">Pilih Barang</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>" 
                                            data-stock="<?php echo $item['quantity']; ?>"
                                            data-barcode="<?php echo htmlspecialchars($item['barcode']); ?>">
                                        <?php echo htmlspecialchars($item['name']); ?> 
                                        (Stok: <?php echo $item['quantity']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="number" name="quantity[]" class="form-control quantity" min="1" value="1" required>
                            <small class="text-muted stock-info"></small>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control barcode" placeholder="Scan barcode" autocomplete="off">
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-danger btn-sm remove-item" disabled>
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-2">
                    <div class="col-12">
                        <button type="button" id="addItem" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus"></i> Tambah Barang
                        </button>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button type="reset" class="btn btn-secondary me-md-2">Reset</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Kirim Permintaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add new item row
    document.getElementById('addItem').addEventListener('click', function() {
        const newRow = document.querySelector('.item-row').cloneNode(true);
        const selects = newRow.querySelectorAll('select, input');
        
        // Clear values
        selects.forEach(select => {
            if (select.type !== 'button') {
                select.value = '';
            }
        });
        
        // Enable remove button for new row
        newRow.querySelector('.remove-item').disabled = false;
        
        // Add event listeners for the new row
        addRowEventListeners(newRow);
        
        // Add to container
        document.getElementById('itemsContainer').appendChild(newRow);
    });
    
    // Add event listeners for the first row
    document.querySelectorAll('.item-row').forEach(row => {
        addRowEventListeners(row);
    });
    
    // Form submission
    document.getElementById('stockRequestForm').addEventListener('submit', function(e) {
        // Additional validation can be added here
        const itemSelects = document.querySelectorAll('.item-select');
        let hasValidItems = false;
        
        itemSelects.forEach(select => {
            if (select.value) {
                hasValidItems = true;
            }
        });
        
        if (!hasValidItems) {
            e.preventDefault();
            alert('Minimal pilih satu barang');
            return false;
        }
        
        return true;
    });
    
    // Barcode scanner simulation
    document.addEventListener('keypress', function(e) {
        if (e.target.classList.contains('barcode')) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const barcode = e.target.value.trim();
                if (barcode) {
                    const row = e.target.closest('.item-row');
                    const select = row.querySelector('select');
                    const option = Array.from(select.options).find(opt => 
                        opt.dataset.barcode === barcode
                    );
                    
                    if (option) {
                        select.value = option.value;
                        select.dispatchEvent(new Event('change'));
                        row.querySelector('.quantity').focus();
                    } else {
                        alert('Barcode tidak ditemukan');
                    }
                    
                    e.target.value = '';
                }
            }
        }
    });
});

function addRowEventListeners(row) {
    const select = row.querySelector('select');
    const quantityInput = row.querySelector('.quantity');
    const stockInfo = row.querySelector('.stock-info');
    const removeBtn = row.querySelector('.remove-item');
    
    // Handle item selection
    select.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const stock = selectedOption ? parseInt(selectedOption.dataset.stock) : 0;
        
        if (stock > 0) {
            quantityInput.max = stock;
            stockInfo.textContent = `Stok tersedia: ${stock}`;
            stockInfo.className = 'text-muted stock-info';
            
            if (quantityInput.value > stock) {
                quantityInput.value = stock;
            }
        } else {
            stockInfo.textContent = 'Stok habis';
            stockInfo.className = 'text-danger stock-info';
            quantityInput.value = '0';
        }
    });
    
    // Handle quantity input
    quantityInput.addEventListener('input', function() {
        const max = parseInt(this.max) || 0;
        if (parseInt(this.value) > max) {
            this.value = max;
        }
    });
    
    // Handle remove button
    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            const rows = document.querySelectorAll('.item-row');
            if (rows.length > 1) {
                row.remove();
            }
        });
    }
}
</script>

<?php include '../footer.php'; ?>
