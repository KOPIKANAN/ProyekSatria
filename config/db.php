<?php
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS kategori_dataset (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_kategori VARCHAR(150) NOT NULL UNIQUE,
            deskripsi TEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->exec("CREATE TABLE IF NOT EXISTS metadata_schema (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kategori_id INT NOT NULL,
            nama_field VARCHAR(150) NOT NULL,
            tipe_field VARCHAR(50) DEFAULT 'text',
            CONSTRAINT fk_schema_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_dataset(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_metadata (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            nama_field VARCHAR(150) NOT NULL,
            nilai_field TEXT,
            CONSTRAINT fk_dataset_metadata FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_dataset_files_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_docs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_dataset_docs_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS feedbacks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            sender_id INT NULL,
            recipient_role ENUM('super_admin','verifikator','produsen_data') NOT NULL,
            divisi ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL,
            message TEXT NOT NULL,
            status ENUM('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
            read_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_feedbacks_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_feedbacks_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            INDEX idx_feedbacks_recipient_status (recipient_role, status),
            INDEX idx_feedbacks_dataset (dataset_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS document_deadlines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            deadline_at DATETIME NOT NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL,
            CONSTRAINT fk_document_deadlines_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_document_deadlines_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            INDEX idx_document_deadlines_at (deadline_at),
            INDEX idx_document_deadlines_dataset (dataset_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS deadline_notification_reads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            deadline_id INT NOT NULL,
            user_id INT NOT NULL,
            read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_deadline_reads_deadline FOREIGN KEY (deadline_id) REFERENCES document_deadlines(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_deadline_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
            UNIQUE KEY uniq_deadline_read_user (deadline_id, user_id),
            INDEX idx_deadline_reads_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        
        
        
        
        $checkDeadlineNama = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'document_deadlines' AND COLUMN_NAME = 'nama_event'");
        $checkDeadlineNama->execute([DB_NAME]);
        $rowDlNama = $checkDeadlineNama->fetch();
        if (intval($rowDlNama['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE document_deadlines ADD COLUMN nama_event VARCHAR(150) NOT NULL DEFAULT 'Tenggat Dokumen' AFTER id");
        }
        
        
        $checkDeadlineNullable = $pdo->prepare("SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'document_deadlines' AND COLUMN_NAME = 'dataset_id'");
        $checkDeadlineNullable->execute([DB_NAME]);
        $rowDl = $checkDeadlineNullable->fetch();
        if ($rowDl && strtoupper((string)($rowDl['IS_NULLABLE'] ?? 'YES')) === 'NO') {
            $pdo->exec("ALTER TABLE document_deadlines MODIFY dataset_id INT NULL DEFAULT NULL");
        }
        
        
        
        $checkDeadlineStart = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'document_deadlines' AND COLUMN_NAME = 'start_at'");
        $checkDeadlineStart->execute([DB_NAME]);
        $rowDlStart = $checkDeadlineStart->fetch();
        if (intval($rowDlStart['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE document_deadlines ADD COLUMN start_at DATETIME NULL DEFAULT NULL");
        }
        
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_notification_reads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            user_id INT NOT NULL,
            seen_updated_at DATETIME NOT NULL,
            read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_dataset_notif_reads_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_dataset_notif_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
            UNIQUE KEY uniq_dataset_notif_read (dataset_id, user_id),
            INDEX idx_dataset_notif_reads_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $checkReplyMsg = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'feedbacks' AND COLUMN_NAME = 'reply_message'");
        $checkReplyMsg->execute([DB_NAME]);
        $rowReplyMsg = $checkReplyMsg->fetch();
        if (intval($rowReplyMsg['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE feedbacks ADD COLUMN reply_message TEXT NULL DEFAULT NULL, ADD COLUMN reply_by INT NULL DEFAULT NULL, ADD COLUMN reply_at TIMESTAMP NULL DEFAULT NULL");
            try {
                $pdo->exec("ALTER TABLE feedbacks ADD CONSTRAINT fk_feedbacks_reply_by FOREIGN KEY (reply_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE");
            } catch (PDOException $eReplyFk) {
            }
        }
        try {
            $fixedCats = ['Invensi Inovasi', 'Litbangjirap', 'Sekretariat'];
            $insertCat = $pdo->prepare('INSERT IGNORE INTO kategori_dataset (nama_kategori, deskripsi) VALUES (?, ?)');
            foreach ($fixedCats as $cn) {
                $insertCat->execute([$cn, '']);
            }
        } catch (PDOException $eCats) {
        }
        try {
            $pdo->exec("INSERT INTO dataset_files (dataset_id, file_path)
                SELECT d.id, d.file_path FROM datasets d
                LEFT JOIN dataset_files f ON f.dataset_id = d.id AND f.file_path = d.file_path
                WHERE d.file_path IS NOT NULL AND TRIM(d.file_path) <> '' AND f.id IS NULL");
        } catch (PDOException $eBackfill) {
        }
        try {
            $pdo->exec("INSERT INTO dataset_docs (dataset_id, file_path)
                SELECT d.id, d.metadata_path FROM datasets d
                LEFT JOIN dataset_docs f ON f.dataset_id = d.id AND f.file_path = d.metadata_path
                WHERE d.metadata_path IS NOT NULL AND TRIM(d.metadata_path) <> '' AND f.id IS NULL");
        } catch (PDOException $eBackfillDoc) {
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_revisions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            requested_by INT NULL,
            note TEXT NOT NULL,
            deadline_at DATETIME NULL,
            status ENUM('not_revised_yet','waiting_for_verification','approved') NOT NULL DEFAULT 'not_revised_yet',
            submitted_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_revision_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_revision_requestor FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            INDEX idx_revision_dataset (dataset_id),
            INDEX idx_revision_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        
        $checkUserDivisi = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'divisi'");
        $checkUserDivisi->execute([DB_NAME]);
        $rowUD = $checkUserDivisi->fetch();
        if (intval($rowUD['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN divisi ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL AFTER role");
        }
        
        $checkFeedbackDivisi = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'feedbacks' AND COLUMN_NAME = 'divisi'");
        $checkFeedbackDivisi->execute([DB_NAME]);
        $rowFD = $checkFeedbackDivisi->fetch();
        if (intval($rowFD['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE feedbacks ADD COLUMN divisi ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL AFTER recipient_role");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS feedback_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            feedback_id INT NOT NULL,
            sender_id INT NULL,
            message TEXT NOT NULL,
            read_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fb_resp_feedback FOREIGN KEY (feedback_id) REFERENCES feedbacks(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_fb_resp_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            INDEX idx_fb_resp_feedback (feedback_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $checkStatus = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'datasets' AND COLUMN_NAME = 'status'");
        $checkStatus->execute([DB_NAME]);
        $rowS = $checkStatus->fetch();
        if (intval($rowS['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE datasets ADD COLUMN status VARCHAR(30) NULL DEFAULT 'pending'");
        }
        $checkCatId = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'datasets' AND COLUMN_NAME = 'category_id'");
        $checkCatId->execute([DB_NAME]);
        $rowC = $checkCatId->fetch();
        if (intval($rowC['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE datasets ADD COLUMN category_id INT NULL");
            $pdo->exec("ALTER TABLE datasets ADD CONSTRAINT fk_datasets_category FOREIGN KEY (category_id) REFERENCES kategori_dataset(id) ON DELETE SET NULL ON UPDATE CASCADE");
        }
        $cols = [
            ['name' => 'jenis_data', 'ddl' => "ALTER TABLE datasets ADD COLUMN jenis_data VARCHAR(50) NULL"],
            ['name' => 'tahun_data', 'ddl' => "ALTER TABLE datasets ADD COLUMN tahun_data INT NULL"],
            ['name' => 'instansi', 'ddl' => "ALTER TABLE datasets ADD COLUMN instansi VARCHAR(150) NULL"],
            ['name' => 'frekuensi_update', 'ddl' => "ALTER TABLE datasets ADD COLUMN frekuensi_update VARCHAR(50) NULL"],
            ['name' => 'tanggal_update', 'ddl' => "ALTER TABLE datasets ADD COLUMN tanggal_update DATE NULL"],
            ['name' => 'deskripsi', 'ddl' => "ALTER TABLE datasets ADD COLUMN deskripsi TEXT NULL"]
        ];
        foreach ($cols as $c) {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'datasets' AND COLUMN_NAME = ?");
            $stmt->execute([DB_NAME, $c['name']]);
            $exists = $stmt->fetch();
            if (intval($exists['c'] ?? 0) === 0) {
                $pdo->exec($c['ddl']);
            }
        }
                        // Siklus status verifikasi dataset.
        $siklusType = $pdo->prepare("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'datasets' AND COLUMN_NAME = 'status_siklus'");
        $siklusType->execute([DB_NAME]);
        $siklusColType = $siklusType->fetchColumn();
        $siklusEnum = "ENUM('diunggah','proses_verifikasi','proses_verifikasi_kembali','disetujui','turun_status') NOT NULL DEFAULT 'diunggah'";
        if ($siklusColType === false) {
            // Instalasi baru: buat kolom siklus status lalu isi dari kolom status yang sudah ada.
            $pdo->exec("ALTER TABLE datasets
                ADD COLUMN status_siklus $siklusEnum,
                ADD COLUMN diunggah_at DATETIME NULL,
                ADD COLUMN verifikasi_at DATETIME NULL,
                ADD COLUMN verifikasi_kembali_at DATETIME NULL,
                ADD COLUMN disetujui_at DATETIME NULL,
                ADD COLUMN turun_status_at DATETIME NULL");
            $pdo->exec("UPDATE datasets SET diunggah_at = created_at");
            $pdo->exec("UPDATE datasets SET status_siklus = 'disetujui', disetujui_at = COALESCE(updated_at, created_at) WHERE status IN ('approved','published')");
            $pdo->exec("UPDATE datasets SET status_siklus = 'proses_verifikasi' WHERE status IN ('waiting_for_revision','revised')");
        } elseif (strpos($siklusColType, 'turun_status') === false) {
            // Naik dari skema lama (diunggah, proses_peninjauan, proses_verifikasi, proses_peninjauan_kembali, sukses).
            $pdo->exec("ALTER TABLE datasets MODIFY status_siklus VARCHAR(40) NOT NULL DEFAULT 'diunggah'");
            $pdo->exec("UPDATE datasets SET verifikasi_at = COALESCE(verifikasi_at, peninjauan_at) WHERE status_siklus = 'proses_peninjauan'");
            $pdo->exec("UPDATE datasets SET status_siklus = 'proses_verifikasi' WHERE status_siklus = 'proses_peninjauan'");
            $pdo->exec("UPDATE datasets SET status_siklus = 'proses_verifikasi_kembali' WHERE status_siklus = 'proses_peninjauan_kembali'");
            $pdo->exec("UPDATE datasets SET status_siklus = 'disetujui' WHERE status_siklus = 'sukses'");
            $pdo->exec("ALTER TABLE datasets
                CHANGE peninjauan_kembali_at verifikasi_kembali_at DATETIME NULL,
                CHANGE sukses_at disetujui_at DATETIME NULL,
                DROP COLUMN peninjauan_at,
                ADD COLUMN turun_status_at DATETIME NULL");
            $pdo->exec("ALTER TABLE datasets MODIFY status_siklus $siklusEnum");
        }

        // Siklus status Verifikasi Perencanaan (sama dengan siklus Verifikasi Dataset).
        try {
            $tblPlan = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'dataset_plans'");
            $tblPlan->execute([DB_NAME]);
            if (intval($tblPlan->fetchColumn()) > 0) {
                $planEnum = "ENUM('diunggah','proses_verifikasi','proses_verifikasi_kembali','disetujui','turun_status') NOT NULL DEFAULT 'diunggah'";
                $colPlan = $pdo->prepare("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'dataset_plans' AND COLUMN_NAME = 'status_siklus'");
                $colPlan->execute([DB_NAME]);
                $planColType = $colPlan->fetchColumn();
                if ($planColType === false) {
                    $pdo->exec("ALTER TABLE dataset_plans
                        ADD COLUMN status_siklus $planEnum,
                        ADD COLUMN diunggah_at DATETIME NULL,
                        ADD COLUMN verifikasi_at DATETIME NULL,
                        ADD COLUMN verifikasi_kembali_at DATETIME NULL,
                        ADD COLUMN disetujui_at DATETIME NULL,
                        ADD COLUMN turun_status_at DATETIME NULL,
                        ADD COLUMN pernah_revisi TINYINT(1) NOT NULL DEFAULT 0");
                    $pdo->exec("UPDATE dataset_plans SET diunggah_at = created_at");
                    $pdo->exec("UPDATE dataset_plans SET status_siklus = 'disetujui', disetujui_at = COALESCE(updated_at, created_at) WHERE status = 'approved'");
                    $pdo->exec("UPDATE dataset_plans SET status_siklus = 'proses_verifikasi', pernah_revisi = 1 WHERE status = 'waiting_for_revision'");
                } elseif (strpos($planColType, 'turun_status') === false) {
                    $pdo->exec("ALTER TABLE dataset_plans MODIFY status_siklus VARCHAR(40) NOT NULL DEFAULT 'diunggah'");
                    $pdo->exec("UPDATE dataset_plans SET verifikasi_at = COALESCE(verifikasi_at, peninjauan_at) WHERE status_siklus = 'proses_peninjauan'");
                    $pdo->exec("UPDATE dataset_plans SET status_siklus = 'proses_verifikasi' WHERE status_siklus = 'proses_peninjauan'");
                    $pdo->exec("UPDATE dataset_plans SET status_siklus = 'proses_verifikasi_kembali' WHERE status_siklus = 'proses_peninjauan_kembali'");
                    $pdo->exec("UPDATE dataset_plans SET status_siklus = 'disetujui' WHERE status_siklus = 'sukses'");
                    $pdo->exec("ALTER TABLE dataset_plans
                        CHANGE peninjauan_kembali_at verifikasi_kembali_at DATETIME NULL,
                        CHANGE sukses_at disetujui_at DATETIME NULL,
                        DROP COLUMN peninjauan_at,
                        ADD COLUMN turun_status_at DATETIME NULL");
                    $pdo->exec("ALTER TABLE dataset_plans MODIFY status_siklus $planEnum");
                }
            }
        } catch (PDOException $ePlanSiklus) {
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataset_metrics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dataset_id INT NOT NULL,
            metric_type VARCHAR(50) NOT NULL,
            metric_value INT NOT NULL DEFAULT 0,
            CONSTRAINT fk_dataset_metrics_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
            INDEX idx_dataset_metrics_dataset (dataset_id),
            INDEX idx_dataset_metrics_type (metric_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        
        $pdo->exec("CREATE TABLE IF NOT EXISTS sicakab_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            bagian VARCHAR(255) NULL,
            sub_bagian VARCHAR(255) NULL,
            program_kegiatan VARCHAR(255) NULL,
            indikator_kinerja VARCHAR(255) NULL,
            tahun INT NULL,
            target TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_sicakab_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
            INDEX idx_sicakab_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        
        $pdo->exec("CREATE TABLE IF NOT EXISTS sicakab_triwulan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            report_id INT NOT NULL,
            tw INT NOT NULL COMMENT 'Triwulan 1-4',
            realisasi DECIMAL(6,2) NULL DEFAULT 0,
            capaian DECIMAL(6,2) NULL DEFAULT 0,
            keterangan TEXT NULL,
            faktor_pendukung TEXT NULL,
            peluang_hambatan TEXT NULL,
            link_dokumen VARCHAR(500) NULL,
            file_dokumen VARCHAR(255) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'draft',
            evaluasi_hasil TEXT NULL,
            evaluasi_rekomendasi TEXT NULL,
            evaluasi_by INT NULL,
            evaluasi_at DATETIME NULL,
            tindak_lanjut_rencana TEXT NULL,
            tindak_lanjut_batas_waktu DATE NULL,
            tindak_lanjut_link VARCHAR(500) NULL,
            tindak_lanjut_file VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_sicakab_tri_report FOREIGN KEY (report_id) REFERENCES sicakab_reports(id) ON DELETE CASCADE ON UPDATE CASCADE,
            UNIQUE KEY uk_sicakab_tri (report_id, tw),
            INDEX idx_sicakab_tri_report (report_id),
            INDEX idx_sicakab_tri_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        
        try {
            $cnt = $pdo->query('SELECT COUNT(*) AS c FROM sicakab_triwulan')->fetch()['c'] ?? 0;
            if (intval($cnt) === 0) {
                $oldReports = $pdo->query('SELECT id, tw1, tw2, tw3, tw4, capaian, keterangan, faktor_pendukung, peluang_hambatan, link_dokumen, file_dokumen, status, evaluasi_hasil, evaluasi_rekomendasi, evaluasi_by, evaluasi_at, tindak_lanjut_rencana, tindak_lanjut_batas_waktu, tindak_lanjut_link, tindak_lanjut_file FROM sicakab_reports WHERE tw1 > 0 OR tw2 > 0 OR tw3 > 0 OR tw4 > 0')->fetchAll();
                $ins = $pdo->prepare('INSERT INTO sicakab_triwulan (report_id, tw, realisasi, capaian, keterangan, faktor_pendukung, peluang_hambatan, link_dokumen, file_dokumen, status, evaluasi_hasil, evaluasi_rekomendasi, evaluasi_by, evaluasi_at, tindak_lanjut_rencana, tindak_lanjut_batas_waktu, tindak_lanjut_link, tindak_lanjut_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($oldReports as $r) {
                    for ($tw = 1; $tw <= 4; $tw++) {
                        $val = floatval($r['tw' . $tw] ?? 0);
                        if ($val > 0) {
                            $ins->execute([$r['id'], $tw, $val, $val, $r['keterangan'], $r['faktor_pendukung'], $r['peluang_hambatan'], $r['link_dokumen'], $r['file_dokumen'], $r['status'], $r['evaluasi_hasil'], $r['evaluasi_rekomendasi'], $r['evaluasi_by'], $r['evaluasi_at'], $r['tindak_lanjut_rencana'], $r['tindak_lanjut_batas_waktu'], $r['tindak_lanjut_link'], $r['tindak_lanjut_file']]);
                        }
                    }
                }
            }
        } catch (PDOException $eMig) {
            
        }

        
        // Pastikan foreign key CASCADE dari sicakab_triwulan ke sicakab_reports
        // selalu terpasang, termasuk pada database lama di mana tabel sudah
        // dibuat sebelum constraint ini ada. Tanpa ini, menghapus laporan bisa
        // meninggalkan data triwulan yatim (tidak sinkron).
        try {
            $checkFkTri = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_triwulan' AND COLUMN_NAME = 'report_id' AND REFERENCED_TABLE_NAME = 'sicakab_reports'");
            $checkFkTri->execute([DB_NAME]);
            $rowFkTri = $checkFkTri->fetch();
            if (intval($rowFkTri['c'] ?? 0) === 0) {
                // Hapus dulu baris triwulan yatim (report_id yang sudah tidak ada di sicakab_reports)
                // supaya ALTER TABLE ADD CONSTRAINT tidak gagal karena data tidak konsisten.
                $pdo->exec("DELETE t FROM sicakab_triwulan t LEFT JOIN sicakab_reports r ON t.report_id = r.id WHERE r.id IS NULL");
                $pdo->exec("ALTER TABLE sicakab_triwulan ADD CONSTRAINT fk_sicakab_tri_report FOREIGN KEY (report_id) REFERENCES sicakab_reports(id) ON DELETE CASCADE ON UPDATE CASCADE");
            }
        } catch (PDOException $eFkTri) {
        }

        
        // Kolom baru untuk tahap 2 form Tindak Lanjut: hasil pelaksanaan
        // tindak lanjut yang diisi user (terpisah dari evaluasi_hasil milik admin).
        // tindak_lanjut_hasil_file bertipe TEXT karena menyimpan JSON array nama
        // file (upload multi-file), bukan hanya satu nama file.
        $checkTlHasil = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_triwulan' AND COLUMN_NAME = 'tindak_lanjut_hasil'");
        $checkTlHasil->execute([DB_NAME]);
        $rowTlHasil = $checkTlHasil->fetch();
        if (intval($rowTlHasil['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE sicakab_triwulan
                ADD COLUMN tindak_lanjut_hasil TEXT NULL AFTER tindak_lanjut_file,
                ADD COLUMN tindak_lanjut_hasil_link VARCHAR(500) NULL AFTER tindak_lanjut_hasil,
                ADD COLUMN tindak_lanjut_hasil_file TEXT NULL AFTER tindak_lanjut_hasil_link");
        } else {
            // Kolom sudah ada dari versi sebelumnya (VARCHAR 255, 1 file saja).
            // Pastikan tipenya TEXT supaya muat menyimpan JSON array banyak file.
            $checkColType = $pdo->prepare("SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_triwulan' AND COLUMN_NAME = 'tindak_lanjut_hasil_file'");
            $checkColType->execute([DB_NAME]);
            $colType = $checkColType->fetch();
            if (strtolower($colType['DATA_TYPE'] ?? '') === 'varchar') {
                $pdo->exec("ALTER TABLE sicakab_triwulan MODIFY COLUMN tindak_lanjut_hasil_file TEXT NULL");
            }
        }

        
        $pdo->exec("CREATE TABLE IF NOT EXISTS sicakab_targets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            bagian VARCHAR(255) NOT NULL,
            sub_bagian VARCHAR(255) NULL,
            program_kegiatan VARCHAR(255) NULL,
            indikator_kinerja VARCHAR(255) NULL,
            tahun INT NOT NULL,
            target_dokumen INT NOT NULL DEFAULT 0,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_sicakab_target_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            INDEX idx_sicakab_target_bagian (bagian),
            INDEX idx_sicakab_target_tahun (tahun)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        
        $checkTargetId = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_reports' AND COLUMN_NAME = 'target_id'");
        $checkTargetId->execute([DB_NAME]);
        $rowTid = $checkTargetId->fetch();
        if (intval($rowTid['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE sicakab_reports ADD COLUMN target_id INT NULL DEFAULT NULL AFTER user_id");
            try {
                $pdo->exec("ALTER TABLE sicakab_reports ADD CONSTRAINT fk_sicakab_report_target FOREIGN KEY (target_id) REFERENCES sicakab_targets(id) ON DELETE SET NULL ON UPDATE CASCADE");
            } catch (PDOException $eTidFk) {
            }
        }

        
        $checkSatuanTarget = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_reports' AND COLUMN_NAME = 'satuan_target'");
        $checkSatuanTarget->execute([DB_NAME]);
        $rowSatuan = $checkSatuanTarget->fetch();
        if (intval($rowSatuan['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE sicakab_reports ADD COLUMN satuan_target VARCHAR(20) NOT NULL DEFAULT 'dokumen' AFTER target");
        }

        
        $checkSatuanTargetT = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sicakab_targets' AND COLUMN_NAME = 'satuan_target'");
        $checkSatuanTargetT->execute([DB_NAME]);
        $rowSatuanT = $checkSatuanTargetT->fetch();
        if (intval($rowSatuanT['c'] ?? 0) === 0) {
            $pdo->exec("ALTER TABLE sicakab_targets ADD COLUMN satuan_target VARCHAR(20) NOT NULL DEFAULT 'dokumen' AFTER target_dokumen");
        }

        
        // Daftar satuan target SI-CAKAB (dulu hardcoded dokumen/persen di kode,
        // sekarang dikelola dinamis oleh admin lewat halaman Kelola Satuan
        // Target -> tabel ini). item_key adalah nilai yang benar-benar
        // disimpan di kolom sicakab_reports.satuan_target /
        // sicakab_targets.satuan_target (sama seperti sebelumnya, supaya
        // data lama "dokumen"/"persen" tetap valid tanpa migrasi data).
        $pdo->exec("CREATE TABLE IF NOT EXISTS sicakab_satuan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_key VARCHAR(50) NOT NULL UNIQUE,
            label VARCHAR(100) NOT NULL,
            is_percen TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $countSatuan = intval($pdo->query('SELECT COUNT(*) FROM sicakab_satuan')->fetchColumn());
        if ($countSatuan === 0) {
            $seedSatuan = $pdo->prepare('INSERT INTO sicakab_satuan (item_key, label, is_percen, sort_order) VALUES (?, ?, ?, ?)');
            $defaultSatuanList = [
                ['dokumen', 'Dokumen', 0, 1],
                ['persen', 'Persen (%)', 1, 2],
                ['laporan', 'Laporan', 0, 3],
                ['paket', 'Paket', 0, 4],
                ['unit', 'Unit', 0, 5],
                ['rekomendasi', 'Rekomendasi', 0, 6],
                ['indeks', 'Indeks', 0, 7],
            ];
            foreach ($defaultSatuanList as $ds) {
                $seedSatuan->execute($ds);
            }
        }
    } catch (PDOException $eEnsure) {
        
    }
} catch (PDOException $e) {
    try {
        $bootstrapDsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        $pdoBootstrap = new PDO($bootstrapDsn, DB_USER, DB_PASS, $options);
        $pdoBootstrap->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdoBootstrap = null;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        try {
            $pdo->query('SELECT 1 FROM users LIMIT 1');
        } catch (PDOException $e2) {
            $schemaPath = __DIR__ . '/../database/schema.sql';
            if (file_exists($schemaPath)) {
                $sql = file_get_contents($schemaPath);
                if ($sql) {
                    $pdo->exec($sql);
                }
            }
        }
    } catch (PDOException $e3) {
        http_response_code(500);
        echo 'Database connection error';
        exit;
    }
}