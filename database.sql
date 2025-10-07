-- Database untuk Sistem Stok Gudang
CREATE DATABASE IF NOT EXISTS stok_gudang;
USE stok_gudang;

-- Tabel untuk user (login dan registrasi)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel untuk kategori barang
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel untuk barang
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    quantity INT DEFAULT 0,
    category_id INT,
    supplier_name VARCHAR(100) DEFAULT NULL,
    barcode VARCHAR(100) DEFAULT NULL UNIQUE,
    date_added DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Tabel untuk riwayat stok (untuk tracking penambahan/pengurangan)
CREATE TABLE stock_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    type ENUM('in', 'out') NOT NULL,
    quantity INT NOT NULL,
    notes TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert beberapa kategori default
INSERT INTO categories (name, description) VALUES
('Elektronik', 'Barang-barang elektronik'),
('Makanan', 'Produk makanan dan minuman'),
('Pakaian', 'Pakaian dan aksesoris'),
('Alat Tulis', 'Peralatan tulis dan kantor'),
('Lainnya', 'Kategori lainnya');

    -- Insert user admin default (password: admin123)
    INSERT INTO users (username, email, password) VALUES
    ('admin', 'admin@stokgudang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
