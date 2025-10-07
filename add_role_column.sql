-- Menambahkan kolom 'role' ke tabel 'users'
ALTER TABLE `users` ADD COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'user' AFTER `password`;

-- Menjadikan user dengan ID 1 sebagai admin sebagai contoh awal
-- Anda bisa mengubah ini nanti untuk user lain
UPDATE `users` SET `role` = 'admin' WHERE `id` = 1;
