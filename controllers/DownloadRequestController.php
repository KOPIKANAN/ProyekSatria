<?php
/**
 * Memproses formulir permohonan unduhan katalog publik.
 * Data permohonan disimpan untuk mengirim email feedback 5 hari setelah download.
 */
class DownloadRequestController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function handle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->fail(405, 'Permohonan unduhan hanya dapat dikirim melalui formulir.');
        }

        $sessionToken = (string)($_SESSION['download_request_csrf'] ?? '');
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        if ($sessionToken === '' || $postedToken === '' || !hash_equals($sessionToken, $postedToken)) {
            $this->fail(419, 'Sesi formulir sudah tidak berlaku. Silakan muat ulang halaman katalog dan isi formulir kembali.');
        }

        // Honeypot sederhana untuk menolak bot formulir.
        if (trim((string)($_POST['website'] ?? '')) !== '') {
            $this->fail(400, 'Permohonan tidak dapat diproses.');
        }

        $datasetId = (int)($_POST['dataset_id'] ?? 0);
        $nama = trim((string)($_POST['nama'] ?? ''));
        $pekerjaan = trim((string)($_POST['pekerjaan'] ?? ''));
        $instansi = trim((string)($_POST['instansi'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $keperluan = trim((string)($_POST['keperluan'] ?? ''));
        $tujuan = trim((string)($_POST['tujuan_penggunaan'] ?? ''));
        $selected = $_POST['files'] ?? [];

        if ($datasetId <= 0) $this->fail(422, 'Dataset tidak valid. Silakan buka kembali detail dataset.');
        if ($nama === '' || strlen($nama) > 600) $this->fail(422, 'Nama lengkap wajib diisi (maksimal 150 karakter).');
        if ($pekerjaan === '' || strlen($pekerjaan) > 600) $this->fail(422, 'Pekerjaan/Jabatan wajib diisi (maksimal 150 karakter).');
        if ($instansi === '' || strlen($instansi) > 800) $this->fail(422, 'Instansi wajib diisi (maksimal 200 karakter).');
        if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail(422, 'Email wajib diisi dengan alamat email yang valid.');
        }
        if ($keperluan === '' || strlen($keperluan) > 400) $this->fail(422, 'Keperluan pengunduhan wajib dipilih.');
        if (!is_array($selected) || count($selected) < 1 || count($selected) > 30) {
            $this->fail(422, 'Pilih minimal satu file dan maksimal 30 file untuk diunduh.');
        }

        $datasetStmt = $this->pdo->prepare('SELECT id, title, file_path, metadata_path, pdf_path FROM datasets WHERE id = ? LIMIT 1');
        $datasetStmt->execute([$datasetId]);
        $dataset = $datasetStmt->fetch(PDO::FETCH_ASSOC);
        if (!$dataset) $this->fail(404, 'Dataset tidak ditemukan. Silakan muat ulang katalog.');

        $allowedNames = [];
        foreach (['file_path', 'metadata_path', 'pdf_path'] as $column) {
            $value = trim((string)($dataset[$column] ?? ''));
            if ($value !== '') $allowedNames[basename($value)] = true;
        }

        $tableQueries = [
            'SELECT file_path FROM dataset_files WHERE dataset_id = ?',
            'SELECT file_path FROM dataset_pdfs WHERE dataset_id = ?',
            'SELECT file_path FROM dataset_docs WHERE dataset_id = ?',
        ];
        foreach ($tableQueries as $sql) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$datasetId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $storedPath) {
                $storedPath = trim((string)$storedPath);
                if ($storedPath !== '') $allowedNames[basename($storedPath)] = true;
            }
        }

        $uploadRoot = realpath(UPLOAD_DATASETS_PATH);
        if ($uploadRoot === false || !is_dir($uploadRoot)) {
            $this->fail(500, 'Folder penyimpanan dataset tidak ditemukan. Hubungi administrator.');
        }

        $files = [];
        foreach ($selected as $rawName) {
            $rawName = trim((string)$rawName);
            $name = basename($rawName);
            if ($name === '' || $name !== $rawName || strpos($rawName, '/') !== false || strpos($rawName, '\\') !== false || !isset($allowedNames[$name])) {
                $this->fail(422, 'Pilihan file tidak sesuai dengan dataset. Silakan buka kembali detail dataset.');
            }
            $fullPath = realpath($uploadRoot . DIRECTORY_SEPARATOR . $name);
            if ($fullPath === false || !is_file($fullPath) || strpos($fullPath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0) {
                $this->fail(404, 'Salah satu file dataset tidak ditemukan di server.');
            }
            $files[$name] = $fullPath;
        }
        if (!$files) $this->fail(422, 'Pilih minimal satu file untuk diunduh.');

        // Buat ZIP ketika lebih dari satu file dipilih agar pengguna menerima satu unduhan.
        $downloadPath = null;
        $downloadName = null;
        $isTemporaryZip = false;
        if (count($files) === 1) {
            $downloadName = array_key_first($files);
            $downloadPath = $files[$downloadName];
        } else {
            if (!class_exists('ZipArchive')) {
                $this->fail(500, 'Ekstensi PHP ZIP belum aktif. Aktifkan ekstensi zip pada PHP XAMPP, lalu coba lagi.');
            }
            $downloadName = 'SATRIA_BRIDA_dataset_' . $datasetId . '_' . date('Ymd_His') . '.zip';
            $downloadPath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'satria_' . bin2hex(random_bytes(12)) . '.zip';
            $zip = new ZipArchive();
            $zipResult = $zip->open($downloadPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($zipResult !== true) $this->fail(500, 'Gagal menyiapkan arsip unduhan. Coba pilih satu file terlebih dahulu.');
            $usedNames = [];
            foreach ($files as $originalName => $fullPath) {
                $entryName = $originalName;
                $ext = pathinfo($originalName, PATHINFO_EXTENSION);
                $stem = pathinfo($originalName, PATHINFO_FILENAME);
                $n = 2;
                while (isset($usedNames[strtolower($entryName)])) {
                    $entryName = $stem . ' (' . $n . ')' . ($ext !== '' ? '.' . $ext : '');
                    $n++;
                }
                $usedNames[strtolower($entryName)] = true;
                if (!$zip->addFile($fullPath, $entryName)) {
                    $zip->close();
                    @unlink($downloadPath);
                    $this->fail(500, 'Gagal menambahkan file ke arsip unduhan.');
                }
            }
            if (!$zip->close() || !is_file($downloadPath)) {
                @unlink($downloadPath);
                $this->fail(500, 'Gagal menyelesaikan arsip unduhan.');
            }
            $isTemporaryZip = true;
        }

        $timezone = new DateTimeZone('Asia/Jakarta');
        $downloadedAt = new DateTimeImmutable('now', $timezone);
        $scheduledAt = $downloadedAt->modify('+5 days');
        $filesJson = json_encode(array_keys($files), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $this->pdo->beginTransaction();
            $insert = $this->pdo->prepare(
                "INSERT INTO download_feedback_queue
                    (dataset_id, recipient_name, pekerjaan, instansi, recipient_email, keperluan,
                     tujuan_penggunaan, files_json, downloaded_at, scheduled_at, status, attempts, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, NOW())"
            );
            $insert->execute([
                $datasetId,
                $nama,
                $pekerjaan,
                $instansi,
                $email,
                $keperluan,
                $tujuan !== '' ? $tujuan : null,
                $filesJson ?: '[]',
                $downloadedAt->format('Y-m-d H:i:s'),
                $scheduledAt->format('Y-m-d H:i:s'),
            ]);

            // Catat setiap file pada log download lama, jika tabel tersedia.
            try {
                $log = $this->pdo->prepare('INSERT INTO download_logs (file_name, user_id, downloaded_at) VALUES (?, ?, ?)');
                $userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
                foreach (array_keys($files) as $fileName) {
                    $log->execute([$fileName, $userId, $downloadedAt->format('Y-m-d H:i:s')]);
                }
            } catch (Throwable $logError) {
                // Kegagalan log lama tidak boleh membatalkan permohonan download.
                error_log('[SATRIA download log] ' . $logError->getMessage());
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($isTemporaryZip && $downloadPath) @unlink($downloadPath);
            error_log('[SATRIA download request] ' . $e->getMessage());
            $this->fail(500, 'Permohonan belum dapat disimpan. Pastikan tabel download_feedback_queue sudah dibuat dari file SQL patch.');
        }

        $extension = strtolower(pathinfo($downloadName, PATHINFO_EXTENSION));
        $mimeTypes = [
            'csv' => 'text/csv; charset=utf-8',
            'pdf' => 'application/pdf',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'zip' => 'application/zip',
        ];
        $mime = $mimeTypes[$extension] ?? 'application/octet-stream';

        while (ob_get_level() > 0) ob_end_clean();
        session_write_close();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
        header('Content-Length: ' . (string)filesize($downloadPath));
        header('Cache-Control: private, no-store, max-age=0');
        readfile($downloadPath);
        if ($isTemporaryZip) @unlink($downloadPath);
        exit;
    }

    private function fail(int $statusCode, string $message): void
    {
        http_response_code($statusCode);
        header('Content-Type: text/html; charset=utf-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Permohonan Unduhan</title>';
        echo '<style>body{font-family:Arial,sans-serif;background:#f4f6f9;padding:32px;color:#172033}.box{max-width:640px;margin:8vh auto;background:#fff;padding:28px;border-radius:14px;box-shadow:0 8px 30px #10233a18}a{color:#0b4264}</style></head><body>';
        echo '<div class="box"><h2>Permohonan Unduhan SATRIA BRIDA</h2><p>' . $safeMessage . '</p><p><a href="javascript:history.back()">Kembali ke katalog</a></p></div></body></html>';
        exit;
    }
}
