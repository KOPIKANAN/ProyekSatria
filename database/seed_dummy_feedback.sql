SET NAMES utf8mb4;

-- =====================================================================
-- SEED DATA DUMMY — untuk mencoba fitur "Log Feedback Produsen Data"
-- Password semua akun di bawah: password123
-- =====================================================================

-- 1) USERS
-- Satu pimpinan, dan dua produsen_data (masing2 punya dataset berbeda)
-- supaya bisa dites bahwa produsen A tidak bisa melihat/membalas
-- feedback milik dataset produsen B.
INSERT INTO users (name, email, password, role, divisi) VALUES
('Budi Santoso (Pimpinan)', 'pimpinan.dummy@brida.test', '$2b$12$CUZmT3tddlfjPseZBpYKZeN9QdzM2DbCAJMjE0NEBo.Wev.niyeBm', 'pimpinan', NULL),
('Siti Rahma (Produsen Litbang)', 'produsen1.dummy@brida.test', '$2b$12$CUZmT3tddlfjPseZBpYKZeN9QdzM2DbCAJMjE0NEBo.Wev.niyeBm', 'produsen', 'litbang'),
('Andi Wijaya (Produsen Inovasi)', 'produsen2.dummy@brida.test', '$2b$12$CUZmT3tddlfjPseZBpYKZeN9QdzM2DbCAJMjE0NEBo.Wev.niyeBm', 'produsen', 'inovasi');

-- Ambil ID user yang baru dibuat via variabel (aman walau AUTO_INCREMENT sudah jalan)
SET @pimpinan_id = (SELECT id FROM users WHERE email = 'pimpinan.dummy@brida.test');
SET @produsen1_id = (SELECT id FROM users WHERE email = 'produsen1.dummy@brida.test');
SET @produsen2_id = (SELECT id FROM users WHERE email = 'produsen2.dummy@brida.test');

-- 2) DATASETS
-- Dataset A milik produsen1, Dataset B milik produsen2
INSERT INTO datasets (title, category, description, year, agency, researcher, location, user_id) VALUES
('Data Stunting Balita Kota Prov X', 'Kesehatan', 'Data prevalensi stunting balita per kecamatan.', 2026, 'Dinas Kesehatan', 'Siti Rahma', 'Prov X', @produsen1_id),
('Data Investasi Daerah Triwulan II', 'Ekonomi', 'Rekap realisasi investasi daerah triwulan II 2026.', 2026, 'Dinas Penanaman Modal', 'Andi Wijaya', 'Prov X', @produsen2_id);

SET @dataset_a = (SELECT id FROM datasets WHERE title = 'Data Stunting Balita Kota Prov X');
SET @dataset_b = (SELECT id FROM datasets WHERE title = 'Data Investasi Daerah Triwulan II');

-- 3) FEEDBACKS — berbagai skenario supaya semua kondisi UI bisa dites
-- (recipient_role selalu 'produsen_data' karena itu yang dites; sender = pimpinan)

-- Skenario 1: Feedback BELUM DIBACA, BELUM DIBALAS, pesan PENDEK
--   -> cek tombol "Beri Feedback" muncul, badge "Belum dibaca"
INSERT INTO feedbacks (dataset_id, sender_id, recipient_role, message, status, created_at) VALUES
(@dataset_a, @pimpinan_id, 'produsen_data', 'Mohon dataset stunting balita untuk tahun 2026 segera dilengkapi kolom sumber datanya.', 'belum_dibaca', NOW() - INTERVAL 3 DAY);

-- Skenario 2: Feedback SUDAH DIBACA, BELUM DIBALAS, pesan PANJANG
--   -> cek preview terpotong di baris, teks lengkap muncul saat dropdown dibuka,
--      tombol "Beri Feedback" + textarea auto-fokus
INSERT INTO feedbacks (dataset_id, sender_id, recipient_role, message, status, read_at, created_at) VALUES
(@dataset_a, @pimpinan_id, 'produsen_data',
'Setelah kami tinjau kembali dataset stunting balita yang disampaikan, terdapat beberapa catatan penting yang perlu segera ditindaklanjuti. Pertama, mohon dilakukan verifikasi ulang terhadap data pada tiga kecamatan yang menunjukkan angka anomali dibanding periode sebelumnya. Kedua, kami memerlukan penjelasan terkait metodologi pengambilan sampel yang digunakan, apakah sudah sesuai dengan standar yang ditetapkan oleh Kementerian Kesehatan. Ketiga, mohon dilampirkan juga dokumen pendukung berupa berita acara pengumpulan data dari puskesmas terkait. Kami harapkan tanggapan dan kelengkapan data ini dapat diselesaikan paling lambat akhir minggu ini mengingat data tersebut akan digunakan untuk laporan triwulanan ke pusat.',
'sudah_dibaca', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 5 DAY);

-- Skenario 3: Feedback SUDAH DIBALAS (single reply)
--   -> cek badge "Sudah dibalas", tombol berubah jadi "Lihat Balasan Saya",
--      isi balasan + waktu balasan muncul di dropdown, form balas TIDAK muncul lagi
INSERT INTO feedbacks (dataset_id, sender_id, recipient_role, message, reply_message, reply_by, reply_at, status, read_at, created_at) VALUES
(@dataset_a, @pimpinan_id, 'produsen_data',
'Data tahun 2025 pada dataset ini sepertinya belum diperbarui. Mohon dicek kembali.',
'Baik, terima kasih atas koreksinya. Kami sudah memperbarui data tahun 2025 sesuai rekap terbaru dari puskesmas dan sudah kami unggah ulang filenya. Mohon dicek kembali, Pak.',
@produsen1_id, NOW() - INTERVAL 1 DAY,
'sudah_dibaca', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 7 DAY);

-- Skenario 4: Feedback untuk PRODUSEN LAIN (dataset_b, milik produsen2)
--   -> cek bahwa produsen1 TIDAK melihat feedback ini, hanya produsen2 yang bisa
INSERT INTO feedbacks (dataset_id, sender_id, recipient_role, message, status, created_at) VALUES
(@dataset_b, @pimpinan_id, 'produsen_data', 'Mohon dilengkapi data investasi untuk sektor UMKM pada triwulan ini.', 'belum_dibaca', NOW() - INTERVAL 1 DAY);

-- Skenario 5: Feedback tanpa dataset_id valid (edge case, dataset sudah dihapus)
--   -> cek tampilan tetap aman ("-" untuk link dataset, tanpa error)
-- (skip kalau schema mewajibkan dataset_id NOT NULL FK valid; boleh dihapus jika error)
