-- Tabel untuk menyimpan pengaturan umum aplikasi
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Menambahkan kode registrasi default
-- Ganti 'RAHASIA123' dengan kode yang Anda inginkan
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('registration_code', 'RAHASIA123')
ON DUPLICATE KEY UPDATE setting_value = 'RAHASIA123';
