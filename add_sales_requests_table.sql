-- Buat tabel untuk menyimpan permintaan penjualan
CREATE TABLE IF NOT EXISTS sales_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_date TIMESTAMP NULL,
    processed_by INT NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tambahkan role 'sales' ke dalam kolom role di tabel users
ALTER TABLE users 
MODIFY COLUMN role ENUM('admin', 'user', 'sales') DEFAULT 'user' NOT NULL
COMMENT 'Role user: admin (full access), user (basic access), sales (hanya bisa request penjualan)';

-- Tambahkan komentar untuk dokumentasi
ALTER TABLE sales_requests 
COMMENT 'Tabel untuk menyimpan permintaan penjualan dari sales';

-- Buat index untuk pencarian yang lebih cepat
CREATE INDEX idx_sales_requests_user ON sales_requests(user_id);
CREATE INDEX idx_sales_requests_status ON sales_requests(status);
CREATE INDEX idx_sales_requests_date ON sales_requests(request_date);
