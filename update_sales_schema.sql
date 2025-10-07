-- Update the users table to include the sales role if it doesn't exist
ALTER TABLE users 
MODIFY COLUMN role ENUM('admin', 'user', 'sales') DEFAULT 'user' NOT NULL
COMMENT 'Role user: admin (full access), user (basic access), sales (hanya bisa request penjualan';

-- Create stock_requests table to track stock reduction requests
CREATE TABLE IF NOT EXISTS stock_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20),
    customer_address TEXT,
    notes TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_date TIMESTAMP NULL,
    processed_by INT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create stock_request_items table to track items in each request
CREATE TABLE IF NOT EXISTS stock_request_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    available_stock INT NOT NULL,
    FOREIGN KEY (request_id) REFERENCES stock_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add barcode column to items table if it doesn't exist
ALTER TABLE items 
ADD COLUMN IF NOT EXISTS barcode VARCHAR(50) UNIQUE AFTER name;

-- Create indexes for better performance (only if they don't exist)
SET @dbname = DATABASE();

-- Check and create index for stock_requests.user_id
SET @table_name = 'stock_requests';
SET @index_name = 'idx_stock_requests_user';
SET @prepared_stmt = (SELECT IF(
    (
        SELECT COUNT(1) FROM information_schema.statistics 
        WHERE table_schema = @dbname 
        AND table_name = @table_name 
        AND index_name = @index_name
    ) > 0,
    'SELECT 1',
    CONCAT('CREATE INDEX ', @index_name, ' ON ', @table_name, '(user_id)')
));
PREPARE stmt FROM @prepared_stmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and create index for stock_requests.status
SET @index_name = 'idx_stock_requests_status';
SET @prepared_stmt = (SELECT IF(
    (
        SELECT COUNT(1) FROM information_schema.statistics 
        WHERE table_schema = @dbname 
        AND table_name = @table_name 
        AND index_name = @index_name
    ) > 0,
    'SELECT 1',
    CONCAT('CREATE INDEX ', @index_name, ' ON ', @table_name, '(status)')
));
PREPARE stmt FROM @prepared_stmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and create index for stock_request_items.request_id
SET @table_name = 'stock_request_items';
SET @index_name = 'idx_stock_request_items_request';
SET @prepared_stmt = (SELECT IF(
    (
        SELECT COUNT(1) FROM information_schema.statistics 
        WHERE table_schema = @dbname 
        AND table_name = @table_name 
        AND index_name = @index_name
    ) > 0,
    'SELECT 1',
    CONCAT('CREATE INDEX ', @index_name, ' ON ', @table_name, '(request_id)')
));
PREPARE stmt FROM @prepared_stmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and create index for stock_request_items.item_id
SET @index_name = 'idx_stock_request_items_item';
SET @prepared_stmt = (SELECT IF(
    (
        SELECT COUNT(1) FROM information_schema.statistics 
        WHERE table_schema = @dbname 
        AND table_name = @table_name 
        AND index_name = @index_name
    ) > 0,
    'SELECT 1',
    CONCAT('CREATE INDEX ', @index_name, ' ON ', @table_name, '(item_id)')
));
PREPARE stmt FROM @prepared_stmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add comments for documentation
ALTER TABLE stock_requests 
COMMENT 'Tabel untuk menyimpan permintaan pengurangan stok dari sales';

ALTER TABLE stock_request_items 
COMMENT 'Tabel untuk menyimpan detail item dalam permintaan pengurangan stok';
