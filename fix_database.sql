-- Perbaikan struktur database untuk sistem permintaan stok

-- 1. Buat tabel stock_requests jika belum ada
CREATE TABLE IF NOT EXISTS stock_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reference_number VARCHAR(50) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    notes TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    processed_by INT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Buat tabel stock_request_items jika belum ada
CREATE TABLE IF NOT EXISTS stock_request_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES stock_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Perbaiki tabel notifications jika diperlukan
ALTER TABLE notifications 
ADD COLUMN IF NOT EXISTS related_id INT NULL,
ADD COLUMN IF NOT EXISTS related_type VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS is_read TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- 4. Tambahkan index untuk performa
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_related ON notifications(related_id, related_type);
CREATE INDEX IF NOT EXISTS idx_stock_requests_status ON stock_requests(status);
CREATE INDEX IF NOT EXISTS idx_stock_requests_user ON stock_requests(user_id);

-- 5. Update tabel stock_history untuk menambahkan reference_id jika belum ada
ALTER TABLE stock_history 
ADD COLUMN IF NOT EXISTS reference_id INT NULL,
ADD COLUMN IF NOT EXISTS reference_type VARCHAR(50) NULL;

-- 6. Pastikan kolom yang diperlukan ada di tabel stock_requests
ALTER TABLE stock_requests
ADD COLUMN IF NOT EXISTS reference_number VARCHAR(50) NOT NULL DEFAULT '' AFTER user_id,
ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100) NOT NULL AFTER reference_number,
ADD COLUMN IF NOT EXISTS notes TEXT AFTER customer_name,
ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' AFTER notes,
ADD COLUMN IF NOT EXISTS processed_by INT NULL AFTER status,
ADD COLUMN IF NOT EXISTS processed_at TIMESTAMP NULL AFTER processed_by,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER processed_at,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- 7. Buat view untuk memudahkan melihat permintaan stok
DROP VIEW IF EXISTS view_stock_requests;
CREATE VIEW view_stock_requests AS
SELECT 
    sr.id,
    sr.reference_number,
    u.username as requester,
    sr.customer_name,
    sr.notes,
    sr.status,
    sr.created_at,
    sr.processed_at,
    (SELECT username FROM users WHERE id = sr.processed_by) as processed_by,
    (SELECT COUNT(*) FROM stock_request_items WHERE request_id = sr.id) as total_items
FROM stock_requests sr
JOIN users u ON sr.user_id = u.id
ORDER BY sr.created_at DESC;
