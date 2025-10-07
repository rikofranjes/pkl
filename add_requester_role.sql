-- Menambahkan role 'requester' ke dalam ENUM
ALTER TABLE users 
MODIFY COLUMN role ENUM('admin', 'user', 'requester') DEFAULT 'user' NOT NULL
COMMENT 'Role user: admin (full access), user (basic access), requester (hanya bisa request pengurangan stok)';
