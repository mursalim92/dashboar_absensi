-- ============================================================
-- log_schema.sql — Tabel audit log aktivitas
-- Jalankan sekali di database u140685763_db_absensi.
-- Catatan: write_log() di auth.php sudah auto-create tabel ini,
-- jadi file ini hanya untuk referensi / backup migration manual.
-- ============================================================

CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED          DEFAULT NULL COMMENT 'FK ke app_user.id (nullable untuk sistem)',
  `user_nama`  VARCHAR(120) NOT NULL DEFAULT '' COMMENT 'Nama/username saat aksi dilakukan',
  `aksi`       VARCHAR(30)  NOT NULL             COMMENT 'Kategori: login, logout, admin, pelanggaran',
  `detail`     TEXT                  DEFAULT NULL COMMENT 'Deskripsi detail aksi',
  `ip_address` VARCHAR(45)  NOT NULL DEFAULT '' COMMENT 'IPv4 atau IPv6',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aksi`       (`aksi`),
  KEY `idx_user_id`    (`user_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Audit log seluruh aktivitas pengguna dashboard';
