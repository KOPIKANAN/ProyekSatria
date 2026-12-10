-- Folder dataset untuk alur Input Dataset produsen (jalankan sekali)
CREATE TABLE IF NOT EXISTS `dataset_folders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `jenis` varchar(50) NOT NULL DEFAULT 'Data Statistik',
  `columns` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_folder` (`name`,`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Isi awal dari dataset yang sudah ada (aplikasi juga menyinkronkan otomatis)
INSERT IGNORE INTO `dataset_folders` (`name`, `category`)
SELECT DISTINCT `title`, `category` FROM `datasets` WHERE `title` <> '' AND `category` <> '';
