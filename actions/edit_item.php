<?php
require_once '../config.php';
requireLogin();

// --- LOGIKA UNTUK MENANGANI FORM SUBMISSION (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $name = ucwords(strtolower($_POST['name'] ?? ''));
    $category_id = $_POST['category_id'] ?? null;
    $supplier_name = $_POST['supplier_name'] ?? '';
    $date_added = $_POST['date_added'] ?? '';
    $description = $_POST['description'] ?? '';
    $barcode = $_POST['barcode'] ?? '';

    if ($item_id && $name && $date_added) {
        try {
            $stmt = $pdo->prepare("UPDATE items SET name = ?, category_id = ?, supplier_name = ?, barcode = ?, date_added = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$name, $category_id ?: null, $supplier_name, $barcode, $date_added, $description, $item_id]);
            $_SESSION['success'] = 'Barang berhasil diperbarui!';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal memperbarui barang: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data tidak lengkap!';
    }
    header('Location: ../index.php');
    exit();
}

// --- LOGIKA UNTUK VALIDASI SANDI & MENAMPILKAN FORM (GET) ---
$item_id = (int)($_GET['id'] ?? 0);
$submitted_password = $_GET['password'] ?? '';

// Ambil sandi yang benar dari DB
$stmt_pass = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'delete_password' LIMIT 1");
$stmt_pass->execute();
$correct_password = $stmt_pass->fetchColumn();

// Validasi sandi
if (empty($submitted_password) || $submitted_password !== $correct_password) {
    $_SESSION['error'] = 'Sandi salah atau Anda tidak memiliki izin untuk mengedit.';
    header('Location: ../index.php');
    exit();
}

// Jika sandi benar, ambil data barang untuk ditampilkan di form
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error'] = 'Barang tidak ditemukan.';
    header('Location: ../index.php');
    exit();
}

// Ambil semua kategori untuk dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// --- TAMPILAN HTML ---
include '../header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Barang: <?= htmlspecialchars($item['name']) ?></h5>
                </div>
                <div class="card-body">
                    <form action="edit_item.php" method="POST">
                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Nama Barang</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($item['name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">Pilih Kategori...</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" <?= ($item['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="supplier_name" class="form-label">Nama Pemasok</label>
                                <input type="text" class="form-control" id="supplier_name" name="supplier_name" value="<?= htmlspecialchars($item['supplier_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="barcode" class="form-label">Barcode</label>
                                <input type="text" class="form-control" id="barcode" name="barcode" value="<?= htmlspecialchars($item['barcode'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="date_added" class="form-label">Tanggal Ditambahkan</label>
                            <input type="date" class="form-control" id="date_added" name="date_added" value="<?= htmlspecialchars($item['date_added']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <small>Jumlah stok tidak dapat diubah di sini. Gunakan fitur Tambah/Kurangi Stok di halaman utama.</small>
                        </div>

                        <div class="d-flex justify-content-end">
                            <a href="../index.php" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
