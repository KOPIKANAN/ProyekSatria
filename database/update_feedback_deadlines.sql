SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS feedbacks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NOT NULL,
  sender_id INT NULL,
  recipient_role ENUM('super_admin','verifikator','produsen_data') NOT NULL,
  message TEXT NOT NULL,
  status ENUM('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedbacks_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_feedbacks_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_feedbacks_recipient_status (recipient_role, status),
  INDEX idx_feedbacks_dataset (dataset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS document_deadlines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NULL DEFAULT NULL,
  deadline_at DATETIME NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_document_deadlines_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_document_deadlines_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_document_deadlines_at (deadline_at),
  INDEX idx_document_deadlines_dataset (dataset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS deadline_notification_reads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  deadline_id INT NOT NULL,
  user_id INT NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_deadline_reads_deadline FOREIGN KEY (deadline_id) REFERENCES document_deadlines(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_deadline_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uniq_deadline_read_user (deadline_id, user_id),
  INDEX idx_deadline_reads_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
