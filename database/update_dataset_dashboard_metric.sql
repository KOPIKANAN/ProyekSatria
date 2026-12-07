USE `satria_brida`;

-- Tambahan kolom untuk mengisi kotak "Data Cepat" (KPI) di dashboard secara
-- MANUAL per dataset, sebagai jalan pintas sementara sebelum penghitungan
-- otomatis dari isi dokumen benar-benar diimplementasikan.
--
-- metric_type  = kotak Data Cepat mana di dashboard yang akan menerima angka
--                ini. Nilai yang valid (harus sama persis, huruf kecil semua):
--                riset, inovasi, peneliti, publikasi, hki, kebijakan,
--                perangkat_lunak, kegiatan. NULL/kosong berarti dataset ini
--                tidak dihitung ke Data Cepat mana pun.
-- metric_value = angka/jumlah yang diinput manual oleh pengisi dataset.
--                Di dashboard, semua metric_value dengan metric_type yang
--                sama akan DIJUMLAHKAN (SUM) menjadi satu angka di kotak
--                Data Cepat terkait.
ALTER TABLE `datasets`
  ADD COLUMN `metric_type` VARCHAR(50) NULL DEFAULT NULL AFTER `deskripsi`,
  ADD COLUMN `metric_value` INT NULL DEFAULT NULL AFTER `metric_type`;

-- =====================================================================
-- OPSIONAL - silakan lewati bagian di bawah ini kalau tidak diperlukan.
--
-- Tanpa bagian ini, SEMUA dataset lama akan punya metric_type/metric_value
-- kosong, sehingga semua kotak Data Cepat di dashboard akan tampil 0 sampai
-- tiap dataset lama dibuka & diisi manual satu per satu.
--
-- Query di bawah ini mengisi otomatis nilai awal berdasarkan pemetaan
-- kategori/judul lama (logika yang sebelumnya dipakai untuk MENGHITUNG,
-- bukan MENJUMLAHKAN), dengan metric_value = 1 per dataset supaya hasilnya
-- setara dengan angka lama. Karena satu dataset sekarang hanya bisa punya
-- SATU metric_type, dataset yang dulu ikut dihitung di lebih dari satu kotak
-- (mis. kategori "Riset Kebijakan" dulu ikut dihitung di kotak Riset DAN
-- Kebijakan) sekarang hanya akan masuk ke kotak pertama yang cocok (Riset).
-- Setelah ini jalan, sebaiknya dicek & diedit manual per dataset supaya
-- angkanya jadi jumlah SEBENARNYA dari isi dokumen, bukan cuma "1".
UPDATE datasets SET metric_type = 'riset', metric_value = 1
  WHERE metric_type IS NULL AND category IN ('Riset', 'Litbangjirap', 'Riset Kebijakan');
UPDATE datasets SET metric_type = 'inovasi', metric_value = 1
  WHERE metric_type IS NULL AND category IN ('Inovasi Daerah', 'Invensi Inovasi');
UPDATE datasets SET metric_type = 'peneliti', metric_value = 1
  WHERE metric_type IS NULL AND LOWER(title) LIKE '%peneliti%';
UPDATE datasets SET metric_type = 'publikasi', metric_value = 1
  WHERE metric_type IS NULL AND category IN ('Publikasi');
UPDATE datasets SET metric_type = 'hki', metric_value = 1
  WHERE metric_type IS NULL AND LOWER(title) LIKE '%kekayaan intelektual%';
UPDATE datasets SET metric_type = 'kebijakan', metric_value = 1
  WHERE metric_type IS NULL AND category IN ('Riset Kebijakan');
UPDATE datasets SET metric_type = 'perangkat_lunak', metric_value = 1
  WHERE metric_type IS NULL AND LOWER(title) LIKE '%perangkat lunak%';
UPDATE datasets SET metric_type = 'kegiatan', metric_value = 1
  WHERE metric_type IS NULL AND category IN ('Kegiatan');
