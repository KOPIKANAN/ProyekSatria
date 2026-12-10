-- Fitur Perencanaan Dataset (jalankan sekali di DB satria_brida)
CREATE TABLE IF NOT EXISTS `plan_templates` (
  `jenis` varchar(50) NOT NULL,
  `sections` longtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `dataset_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dataset_title` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `jenis` varchar(50) DEFAULT NULL,
  `tahun` int(11) NOT NULL,
  `answers` longtext NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'waiting_for_verification',
  `revision_note` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_plan` (`dataset_title`,`category`,`tahun`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
