USE `satria_brida`;
-- Jalankan sekali untuk menghapus baris tenggat waktu dengan tanggal rusak (0000-00-00 dst)
-- yang menyebabkan notifikasi "Deadline telah terlewati" muncul terus padahal datanya tidak valid.
DELETE FROM document_deadlines WHERE deadline_at < '1970-01-01 00:00:00';
