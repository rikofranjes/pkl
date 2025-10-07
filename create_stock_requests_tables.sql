-- Create stock_requests table to track stock reduction requests
CREATE TABLE IF NOT EXISTS stock_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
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

-- Create indexes for better performance
CREATE INDEX idx_stock_requests_user ON stock_requests(user_id);
CREATE INDEX idx_stock_requests_status ON stock_requests(status);
CREATE INDEX idx_stock_request_items_request ON stock_request_items(request_id);
CREATE INDEX idx_stock_request_items_item ON stock_request_items(item_id);

-- Add comments for documentation
ALTER TABLE stock_requests 
COMMENT 'Tabel untuk menyimpan permintaan pengurangan stok dari sales';

ALTER TABLE stock_request_items 
COMMENT 'Tabel untuk menyimpan detail item dalam permintaan pengurangan stok';
