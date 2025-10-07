-- Migration untuk menambahkan kolom supplier_name ke tabel items
USE stok_gudang;

-- Tambahkan kolom supplier_name ke tabel items
ALTER TABLE items ADD COLUMN supplier_name VARCHAR(100) DEFAULT NULL AFTER category_id;

-- Update beberapa data contoh (opsional)
UPDATE items SET supplier_name = 'PT. Supplier Default' WHERE supplier_name IS NULL;

-- Tampilkan struktur tabel yang sudah diperbarui
DESCRIBE items;
