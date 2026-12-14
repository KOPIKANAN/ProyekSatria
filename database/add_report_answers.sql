-- Simpan isian tambahan formulir Pelaporan Data (jalankan sekali)
ALTER TABLE `datasets` ADD COLUMN IF NOT EXISTS `report_answers` longtext DEFAULT NULL;
