-- Migration to add barcode column to items table
USE stok_gudang;

-- Add barcode column to items table
-- It's set to UNIQUE to prevent duplicate barcodes, but can be NULL if an item doesn't have one.
ALTER TABLE items ADD COLUMN barcode VARCHAR(100) DEFAULT NULL UNIQUE AFTER supplier_name;

-- Display the updated table structure
DESCRIBE items;
