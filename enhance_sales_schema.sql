-- Add columns to sales_requests table for enhanced sales features
ALTER TABLE sales_requests
ADD COLUMN customer_phone VARCHAR(20) AFTER customer_name,
ADD COLUMN customer_address TEXT AFTER customer_phone,
ADD COLUMN expected_date DATE AFTER notes,
ADD COLUMN payment_method ENUM('cash', 'credit', 'transfer', 'other') DEFAULT 'cash' AFTER expected_date,
ADD COLUMN discount DECIMAL(10,2) DEFAULT 0 AFTER payment_method,
ADD COLUMN tax DECIMAL(10,2) DEFAULT 0 AFTER discount,
ADD COLUMN total_amount DECIMAL(15,2) DEFAULT 0 AFTER tax,
ADD COLUMN is_urgent BOOLEAN DEFAULT FALSE AFTER total_amount,
ADD COLUMN reference_number VARCHAR(50) AFTER is_urgent,
ADD COLUMN shipping_method VARCHAR(50) AFTER reference_number,
ADD COLUMN shipping_cost DECIMAL(10,2) DEFAULT 0 AFTER shipping_method;

-- Add barcode column to items table if not exists
ALTER TABLE items 
ADD COLUMN barcode VARCHAR(50) UNIQUE AFTER name;

-- Create table for sales request items (to support multiple items per request)
CREATE TABLE IF NOT EXISTS sales_request_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sales_request_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    subtotal DECIMAL(15,2) GENERATED ALWAYS AS (quantity * price) STORED,
    notes TEXT,
    FOREIGN KEY (sales_request_id) REFERENCES sales_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create index for better performance
CREATE INDEX idx_sales_request_items_request ON sales_request_items(sales_request_id);
CREATE INDEX idx_sales_request_items_item ON sales_request_items(item_id);

-- Update sales_requests table to remove direct item_id and quantity
ALTER TABLE sales_requests
DROP FOREIGN KEY sales_requests_ibfk_2,  -- Drop the foreign key constraint first
DROP COLUMN item_id,
DROP COLUMN quantity;
