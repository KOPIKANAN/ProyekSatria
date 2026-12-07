USE `satria_brida`;

-- Sebelumnya status "sudah dibaca" untuk notifikasi Disetujui/Revisi disimpan
-- di PHP session ($_SESSION['notif_last_seen_...']). Ini menyebabkan bug:
-- setiap kali user login ulang / session habis, SEMUA notifikasi lama
-- (termasuk yang sudah sangat lama) muncul lagi sekaligus (flood),
-- dan sebaliknya notifikasi bisa hilang permanen hanya karena reload halaman.
-- Tabel ini membuat status "sudah dibaca" persisten per akun (bukan per session).
CREATE TABLE IF NOT EXISTS dataset_notification_reads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NOT NULL,
  user_id INT NOT NULL,
  seen_updated_at DATETIME NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dataset_notif_reads_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_dataset_notif_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uniq_dataset_notif_read (dataset_id, user_id),
  INDEX idx_dataset_notif_reads_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
