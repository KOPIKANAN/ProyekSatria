USE `satria_brida`;

-- Tambah kolom nama_event supaya setiap tenggat punya nama/judul yang jelas
-- (mis. "Pengumpulan Laporan Triwulan Litbang"), tidak cuma tanggal & jam.
-- Baris lama otomatis diisi 'Tenggat Dokumen' agar tidak ada nilai kosong.
ALTER TABLE `document_deadlines`
  ADD COLUMN `nama_event` VARCHAR(150) NOT NULL DEFAULT 'Tenggat Dokumen' AFTER `id`;

UPDATE `document_deadlines`
SET `nama_event` = 'Tenggat Dokumen'
WHERE `nama_event` = '' OR `nama_event` IS NULL;
