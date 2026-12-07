SET NAMES utf8mb4;

-- Menambahkan kolom balasan pada tabel feedbacks agar produsen data
-- dapat mengirimkan feedback balasan kepada pimpinan.
-- Alur: [pimpinan] -> [produsen] -> [pimpinan]
ALTER TABLE feedbacks
  ADD COLUMN reply_message TEXT NULL DEFAULT NULL AFTER message,
  ADD COLUMN reply_by INT NULL DEFAULT NULL AFTER reply_message,
  ADD COLUMN reply_at TIMESTAMP NULL DEFAULT NULL AFTER reply_by;

ALTER TABLE feedbacks
  ADD CONSTRAINT fk_feedbacks_reply_by FOREIGN KEY (reply_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE;
