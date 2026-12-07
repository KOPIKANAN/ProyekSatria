-- Tabel pengaturan umum (key-value), dipakai antara lain untuk fitur Guide Book
-- agar file panduan bisa diganti oleh admin tanpa perlu ubah kode.
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) PRIMARY KEY,
  `value` VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nilai awal: pakai file Guide Book yang sudah ada di assets/pdf, supaya tombol
-- Guide Book di halaman utama tetap jalan tanpa perlu admin upload dulu.
INSERT INTO settings (`key`, `value`) VALUES
  ('guidebook_file', 'assets/pdf/Guidebook SATRIA BRIDA.pdf'),
  ('guidebook_original_name', 'Guidebook SATRIA BRIDA.pdf')
ON DUPLICATE KEY UPDATE `key` = `key`;
