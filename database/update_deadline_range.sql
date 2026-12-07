USE `satria_brida`;

-- Mengubah tenggat dari satu tanggal menjadi RANGE (tanggal mulai - tanggal akhir).
-- deadline_at TETAP dipakai sebagai tanggal AKHIR (data lama otomatis jadi "berakhir" di tanggal itu).
-- start_at kolom baru untuk tanggal MULAI, boleh NULL (artinya tenggat langsung aktif sejak dibuat).
-- Catatan: config/db.php sudah otomatis menjalankan ALTER ini juga saat aplikasi diakses,
-- jadi file ini hanya untuk jaga-jaga / dijalankan manual kalau perlu.
SET @col_exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = 'satria_brida' AND TABLE_NAME = 'document_deadlines' AND COLUMN_NAME = 'start_at'
);
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE document_deadlines ADD COLUMN start_at DATETIME NULL DEFAULT NULL AFTER nama_event',
  'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
