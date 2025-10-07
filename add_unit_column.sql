-- Add unit column to items table
ALTER TABLE items 
ADD COLUMN unit VARCHAR(20) DEFAULT 'pcs' AFTER quantity;

-- Update existing items to have a default unit value if needed
UPDATE items SET unit = 'pcs' WHERE unit IS NULL;
