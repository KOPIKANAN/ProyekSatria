-- Fix: dataset yang diisi oleh super_admin atas nama divisi lain ikut
-- "tak bertuan" karena kepemilikan divisi hanya diturunkan dari divisi
-- akun pengunggah (users.divisi), yang NULL untuk super_admin. Akibatnya
-- dataset tersebut jatuh ke kelompok "Lainnya" dan tidak muncul di
-- katalog/manajemen dataset milik divisi yang sebenarnya.
--
-- Kolom ini opsional (NULL = ikuti divisi pengunggah seperti sebelumnya,
-- perilaku untuk upload oleh produsen tetap sama). Saat admin mengisi
-- dataset, admin memilih divisi pemilik secara eksplisit dari dropdown baru
-- di form Tambah/Edit Dataset, dan nilai ini diprioritaskan (COALESCE)
-- di atas divisi pengunggah saat menentukan lingkup/bidang dataset.
ALTER TABLE datasets
  ADD COLUMN target_divisi ENUM('sekretariat', 'inovasi', 'litbang') NULL DEFAULT NULL AFTER user_id;
