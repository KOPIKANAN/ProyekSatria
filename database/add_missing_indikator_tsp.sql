-- Menambahkan Indikator Kinerja (level 4) yang belum ada untuk Bagian
-- "Tujuan, Sasaran, dan Program" (id=1). Sebelumnya ke-4 item level 3
-- (Tujuan, Sasaran, dan 2 Program) di bawah Bagian ini tidak memiliki
-- Indikator Kinerja sama sekali, sehingga dropdown "Indikator Kinerja"
-- selalu kosong saat item-item ini dipilih di form Tambah/Edit Laporan.
--
-- Data indikator diambil dari file SI-CAKAB 2026.xlsx sheet
-- "Tujuan, Sasaran, Program".
--
-- Jalankan file ini SEKALI SAJA setelah database/update_sicakab_dropdown_items.sql.
-- ON DUPLICATE KEY UPDATE tidak dipakai di sini karena tabel tidak punya unique
-- key pada kombinasi (parent_id, label); id sudah dibuat eksplisit agar aman
-- dijalankan ulang (INSERT IGNORE) tanpa duplikasi baris.

INSERT IGNORE INTO `sicakab_dropdown_items` (`id`, `level`, `parent_id`, `item_key`, `label`, `sort_order`, `is_active`) VALUES
-- Tujuan: Terwujudnya ekosistem riset dan inovasi daerah (parent_id=2)
(106, 4, 2, 'tsp_p1_i1', 'Indeks Inovasi Daerah', 0, 1),

-- Sasaran: Berdayagunanya hasil riset dan inovasi dalam perumusan kebijakan (parent_id=3)
(107, 4, 3, 'tsp_p2_i1', 'Persentase Inovasi daerah dengan nilai kematangan tinggi', 0, 1),
(108, 4, 3, 'tsp_p2_i2', 'Persentase rekomendasi kebijakan berbasis hasil riset dan inovasi yang ditindaklanjuti', 1, 1),

-- Program: PROGRAM RISET DAN INOVASI DAERAH (parent_id=4)
(109, 4, 4, 'tsp_p3_i1', 'Jumlah Hak Kekayaan Intelektual yang difasilitasi', 0, 1),
(110, 4, 4, 'tsp_p3_i2', 'Jumlah hasil riset dan inovasi yang dipublikasikan dalam jurnal ilmiah/buku/proceeding/pemakalah', 1, 1),
(111, 4, 4, 'tsp_p3_i3', 'Jumlah Fasilitasi, Pembinaan, Bimbingan, Teknis dan Supervisi terkait Riset dan Inovasi di daerah', 2, 1),

-- Program: PROGRAM PENUNJANG URUSAN PEMERINTAHAN DAERAH PROVINSI (parent_id=5)
(112, 4, 5, 'tsp_p4_i1', 'Persentase indikator program yang tercapai', 0, 1),
(113, 4, 5, 'tsp_p4_i2', 'Persentase realisasi anggaran', 1, 1),
(114, 4, 5, 'tsp_p4_i3', 'Indeks profesionalitas ASN', 2, 1),
(115, 4, 5, 'tsp_p4_i4', 'Nilai SAKIP Perangkat Daerah', 3, 1);
