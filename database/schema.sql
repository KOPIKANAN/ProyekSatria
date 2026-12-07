CREATE DATABASE IF NOT EXISTS `satria_brida` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `satria_brida`;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('super_admin','produsen','publik','pimpinan','verifikator') NOT NULL DEFAULT 'publik',
  divisi ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS datasets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT,
  year INT,
  agency VARCHAR(150),
  researcher VARCHAR(150),
  location VARCHAR(150),
  file_path VARCHAR(255),
  metadata_path VARCHAR(255),
  user_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_datasets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS metadata (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NOT NULL,
  content TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_metadata_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kategori dataset (struktur dari Excel)
CREATE TABLE IF NOT EXISTS kategori_dataset (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(150) NOT NULL UNIQUE,
  deskripsi TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Skema metadata per kategori (header kolom dari Excel)
CREATE TABLE IF NOT EXISTS metadata_schema (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT NOT NULL,
  nama_field VARCHAR(150) NOT NULL,
  tipe_field VARCHAR(50) DEFAULT 'text',
  CONSTRAINT fk_schema_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_dataset(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nilai metadata per dataset (name/value)
CREATE TABLE IF NOT EXISTS dataset_metadata (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NOT NULL,
  nama_field VARCHAR(150) NOT NULL,
  nilai_field TEXT,
  CONSTRAINT fk_dataset_metadata FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tambahan kolom opsional pada datasets agar mapping lebih lengkap
ALTER TABLE datasets
  ADD COLUMN status VARCHAR(30) NULL DEFAULT 'pending',
  ADD COLUMN category_id INT NULL,
  ADD CONSTRAINT fk_datasets_category FOREIGN KEY (category_id) REFERENCES kategori_dataset(id) ON DELETE SET NULL ON UPDATE CASCADE;
CREATE TABLE IF NOT EXISTS peneliti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  institution VARCHAR(150),
  field VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inovasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  year INT,
  category VARCHAR(100),
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS publikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  year INT,
  journal VARCHAR(150),
  authors VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hki (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  year INT,
  type VARCHAR(100),
  owner VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kegiatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  date DATE,
  location VARCHAR(150),
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS repositori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  url VARCHAR(255),
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS feedbacks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dataset_id INT NOT NULL,
  sender_id INT NULL,
  recipient_role ENUM('super_admin','verifikator','produsen_data') NOT NULL,
  divisi ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL,
  message TEXT NOT NULL,
  reply_message TEXT NULL DEFAULT NULL,
  reply_by INT NULL DEFAULT NULL,
  reply_at TIMESTAMP NULL DEFAULT NULL,
  status ENUM('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedbacks_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_feedbacks_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_feedbacks_reply_by FOREIGN KEY (reply_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_feedbacks_recipient_status (recipient_role, status),
  INDEX idx_feedbacks_dataset (dataset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS document_deadlines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_event VARCHAR(150) NOT NULL DEFAULT 'Tenggat Dokumen',
  start_at DATETIME NULL DEFAULT NULL,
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
-- Tracking notifikasi status dataset (Disetujui/Revisi) per akun, bukan per session,
-- supaya tidak flood ulang tiap login baru dan tidak hilang permanen saat reload.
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
INSERT INTO users (name,email,password,role)
VALUES (
  'Admin',
  'admin@satria.local',
  '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu',
  'super_admin'
);
