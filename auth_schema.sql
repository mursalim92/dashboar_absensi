-- Tabel akun login dashboard. Jalankan sekali di database u140685763_db_absensi.
-- Catatan: kolom `password` disimpan PLAINTEXT agar Supervisor dapat melihatnya
-- (sesuai kebutuhan). Untuk keamanan lebih baik, ganti ke hash (lihat README).

CREATE TABLE IF NOT EXISTS `app_user` (
  `id`         INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `nama`       VARCHAR(100) DEFAULT NULL,
  `role`       ENUM('user','supervisor') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Akun awal (ganti password setelah login pertama):
INSERT INTO `app_user` (`username`, `password`, `nama`, `role`) VALUES
('supervisor', 'super123', 'Supervisor Utama', 'supervisor'),
('user',       'user123',  'User Biasa',       'user')
ON DUPLICATE KEY UPDATE username = username;
