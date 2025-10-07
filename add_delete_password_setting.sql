-- Menambahkan pengaturan untuk sandi hapus barang
-- Ganti 'HAPUS123' dengan sandi default yang Anda inginkan
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('delete_password', 'HAPUS123')
ON DUPLICATE KEY UPDATE setting_value = 'HAPUS123';
