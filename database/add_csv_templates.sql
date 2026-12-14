-- Template CSV Pelaporan Data per jenis data (jalankan sekali)
CREATE TABLE IF NOT EXISTS `csv_templates` (
  `jenis` varchar(50) NOT NULL,
  `columns` text NOT NULL,
  `rows` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
