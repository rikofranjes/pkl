-- Tambahkan kolom request_type ke tabel stock_requests
ALTER TABLE stock_requests 
ADD COLUMN request_type ENUM('in', 'out') DEFAULT 'out' AFTER id,
ADD COLUMN reference_number VARCHAR(50) AFTER notes,
ADD COLUMN approved_by INT NULL AFTER processed_by,
ADD CONSTRAINT fk_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

-- Update data yang sudah ada
UPDATE stock_requests SET request_type = 'out';

-- Tambahkan index untuk pencarian yang lebih cepat
CREATE INDEX IF NOT EXISTS idx_stock_requests_type ON stock_requests(request_type);
CREATE INDEX IF NOT EXISTS idx_stock_requests_reference ON stock_requests(reference_number);
