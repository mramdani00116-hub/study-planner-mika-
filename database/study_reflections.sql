-- Study Planner with Mika AI
-- Struktur tabel untuk fitur Catatan & Refleksi Belajar.
-- Aman dijalankan jika tabel sudah tersedia karena menggunakan IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS `study_reflections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mood` VARCHAR(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_label` VARCHAR(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Refleksi Harian',
  `content` TEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  `takeaway` VARCHAR(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reflections_user_created` (`user_id`, `created_at`),
  KEY `idx_reflections_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
