
<?php

class PublicationDownloadController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function handle(): void
    {
        // Pastikan session aktif
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Hanya menerima POST
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->fail(
                405,
                'Permohonan unduhan harus dikirim melalui formulir.'
            );
        }

        // Validasi CSRF
        $sessionToken = (string)($_SESSION['publication_download_csrf'] ?? '');
        $postedToken = (string)($_POST['csrf_token'] ?? '');

        if (
            $sessionToken === '' ||
            $postedToken === '' ||
            !hash_equals($sessionToken, $postedToken)
        ) {
            $this->fail(
                419,
                'Sesi formulir sudah tidak berlaku. Muat ulang halaman dan coba kembali.'
            );
        }

        // Honeypot anti-bot
        if (trim((string)($_POST['website'] ?? '')) !== '') {
            $this->fail(400, 'Permohonan tidak dapat diproses.');
        }

        // Ambil data formulir
        $publicationId = (int)($_POST['publication_id'] ?? 0);
        $nama = trim((string)($_POST['nama'] ?? ''));
        $pekerjaan = trim((string)($_POST['pekerjaan'] ?? ''));
        $instansi = trim((string)($_POST['instansi'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $keperluan = trim((string)($_POST['keperluan'] ?? ''));
        $tujuan = trim((string)($_POST['tujuan_penggunaan'] ?? ''));

        // Validasi input
        if ($publicationId <= 0) {
            $this->fail(422, 'Publikasi tidak valid.');
        }

        if ($nama === '' || mb_strlen($nama) > 150) {
            $this->fail(
                422,
                'Nama lengkap wajib diisi maksimal 150 karakter.'
            );
        }

        if ($pekerjaan === '' || mb_strlen($pekerjaan) > 150) {
            $this->fail(
                422,
                'Pekerjaan/Jabatan wajib diisi maksimal 150 karakter.'
            );
        }

        if ($instansi === '' || mb_strlen($instansi) > 200) {
            $this->fail(
                422,
                'Instansi wajib diisi maksimal 200 karakter.'
            );
        }

        if (
            $email === '' ||
            mb_strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $this->fail(422, 'Masukkan alamat email yang valid.');
        }

        if ($keperluan === '' || mb_strlen($keperluan) > 150) {
            $this->fail(
                422,
                'Keperluan pengunduhan wajib dipilih.'
            );
        }

        if (mb_strlen($tujuan) > 2000) {
            $this->fail(
                422,
                'Tujuan penggunaan maksimal 2000 karakter.'
            );
        }

        // Ambil data publikasi dari database
        $stmt = $this->pdo->prepare(
            "SELECT id, title, pdf_path, original_pdf_name
             FROM policy_briefs
             WHERE id = ?
             LIMIT 1"
        );

        $stmt->execute([$publicationId]);
        $publication = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$publication || empty($publication['pdf_path'])) {
            $this->fail(
                404,
                'Dokumen publikasi tidak ditemukan.'
            );
        }

        // Validasi lokasi file PDF
        $relativePath = ltrim(
            (string)$publication['pdf_path'],
            '/\\'
        );

        $filePath = realpath(
            __DIR__ . '/../' . $relativePath
        );

        $allowedRoot = realpath(UPLOAD_POLICY_BRIEF_PATH);

        $rootPrefix = $allowedRoot
            ? rtrim($allowedRoot, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
            : '';

        if (
            !$filePath ||
            !is_file($filePath) ||
            !$allowedRoot ||
            strpos($filePath, $rootPrefix) !== 0
        ) {
            $this->fail(
                404,
                'File PDF tidak ditemukan di server.'
            );
        }

        // Nama file unduhan
        $downloadName = !empty($publication['original_pdf_name'])
            ? basename($publication['original_pdf_name'])
            : basename($filePath);

        // Jadwal feedback 5 hari setelah unduhan
        $timezone = new DateTimeZone('Asia/Jakarta');

        $downloadedAt = new DateTimeImmutable(
            'now',
            $timezone
        );

        $scheduledAt = $downloadedAt->modify('+5 days');

        $filesJson = json_encode(
            [$downloadName],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($filesJson === false) {
            $filesJson = '[]';
        }

        try {
            $this->pdo->beginTransaction();

            // Simpan antrean feedback publikasi
            $insert = $this->pdo->prepare(
                "INSERT INTO download_feedback_queue
                (
                    dataset_id,
                    source_type,
                    publication_id,
                    recipient_name,
                    pekerjaan,
                    instansi,
                    recipient_email,
                    keperluan,
                    tujuan_penggunaan,
                    files_json,
                    downloaded_at,
                    scheduled_at,
                    status,
                    attempts,
                    created_at
                )
                VALUES
                (
                    NULL,
                    'publication',
                    ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    'pending',
                    0,
                    NOW()
                )"
            );

            $insert->execute([
                $publicationId,
                $nama,
                $pekerjaan,
                $instansi,
                $email,
                $keperluan,
                $tujuan !== '' ? $tujuan : null,
                $filesJson,
                $downloadedAt->format('Y-m-d H:i:s'),
                $scheduledAt->format('Y-m-d H:i:s'),
            ]);

            // Catat log unduhan umum
            try {
                $log = $this->pdo->prepare(
                    "INSERT INTO download_logs
                    (file_name, user_id, downloaded_at)
                    VALUES (?, ?, ?)"
                );

                $log->execute([
                    $downloadName,
                    $_SESSION['user']['id'] ?? null,
                    $downloadedAt->format('Y-m-d H:i:s')
                ]);

            } catch (Throwable $logError) {
                // Log umum bersifat tambahan.
                // Kegagalan log tidak membatalkan antrean feedback.
                error_log(
                    '[SATRIA publication log] '
                    . $logError->getMessage()
                );
            }

            $this->pdo->commit();

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                '[SATRIA publication download] '
                . $e->getMessage()
            );

            $this->fail(
                500,
                'Gagal menyimpan permohonan unduhan. Silakan coba kembali.'
            );
        }

        // Hapus token agar formulir tidak diproses ulang
        unset($_SESSION['publication_download_csrf']);

        // Pastikan tidak ada output sebelum PDF
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Tutup session sebelum mengirim file
        session_write_close();

        // Kirim file PDF
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/pdf');

        header(
            'Content-Disposition: attachment; filename="'
            . rawurlencode($downloadName)
            . '"'
        );

        header(
            'Content-Length: ' . filesize($filePath)
        );

        header(
            'Cache-Control: private, no-store, max-age=0'
        );

        readfile($filePath);
        exit;
    }

    // Menampilkan pesan kesalahan
    private function fail(
        int $statusCode,
        string $message
    ): void {

        http_response_code($statusCode);

        header('Content-Type: text/html; charset=utf-8');

        $safeMessage = htmlspecialchars(
            $message,
            ENT_QUOTES,
            'UTF-8'
        );

        echo '<!doctype html>';
        echo '<html lang="id">';
        echo '<head>';
        echo '<meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Permohonan Unduhan</title>';
        echo '</head>';
        echo '<body>';

        echo '<h3>Permohonan Unduhan SATRIA BRIDA</h3>';
        echo '<p>' . $safeMessage . '</p>';
        echo '<a href="javascript:history.back()">Kembali</a>';

        echo '</body>';
        echo '</html>';

        exit;
    }
}
