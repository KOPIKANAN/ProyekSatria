<?php
class DashboardController extends BaseController
{
    public function publicHome()
    {
        $yearCtx = $this->resolveYearContext();
        $stats = $this->getStats($yearCtx['selectedYear']);
        $settingModel = new Setting($this->pdo);
        $guidebookFile = $settingModel->get('guidebook_file', 'assets/pdf/Guidebook SATRIA BRIDA.pdf');
        return $this->render('public/home', array_merge(['stats' => $stats, 'guidebookFile' => $guidebookFile], $yearCtx));
    }
    public function publicDashboard()
    {
        $yearCtx = $this->resolveYearContext();
        $stats = $this->getStats($yearCtx['selectedYear']);
        return $this->render('dashboard/public_dashboard', array_merge(['stats' => $stats], $yearCtx));
    }
    public function adminDashboard()
    {
        $yearCtx = $this->resolveYearContext();
        $stats = $this->getStats($yearCtx['selectedYear']);
        if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'super_admin') {
            $feedbackModel = new Feedback($this->pdo);
            $feedbacks = array_slice($feedbackModel->receivedByRole('super_admin'), 0, 20);
            return $this->render('admin/dashboard', array_merge(['stats' => $stats, 'feedbacks' => $feedbacks, 'userName' => $_SESSION['user']['name'] ?? ''], $yearCtx));
        }
        if (isset($_SESSION['user']['role']) && strtolower(trim($_SESSION['user']['role'])) === 'verifikator') {
            $datasetModel = new Dataset($this->pdo);
            $datasets = $datasetModel->all();
            $pending = 0;
            $verified = 0;
            $inRevision = 0;
            foreach ($datasets as $d) {
                $st = strtolower(trim((string)($d['status'] ?? 'pending')));
                if (in_array($st, ['approved', 'published'], true)) $verified++;
                elseif (in_array($st, ['waiting_for_revision', 'revised'], true)) $inRevision++;
                else $pending++;
            }
            $deadlineModel = new Deadline($this->pdo);
            $deadlineNotifications = $deadlineModel->notificationItems('verifikator', $_SESSION['user']['id'] ?? null);
            return $this->render('admin/verifikator_dashboard', array_merge([
                'stats' => array_merge($stats, ['pending' => $pending, 'verified' => $verified, 'in_revision' => $inRevision]),
                'userName' => $_SESSION['user']['name'] ?? 'Verifikator',
                'deadlineNotifications' => $deadlineNotifications,
            ], $yearCtx));
        }
        if (isset($_SESSION['user']['role']) && in_array(strtolower(trim($_SESSION['user']['role'])), ['produsen_data', 'produsen'])) {
            $ownerId = $_SESSION['user']['id'] ?? null;
            $model = new Dataset($this->pdo);
            $myDatasets = $model->all('', '', '', $ownerId);
            $totalMy = count($myDatasets);
            $pending = 0;
            $approved = 0;
            $revised = 0;
            $yearsMap = [];
            foreach ($myDatasets as $d) {
                $y = intval($d['year'] ?? 0);
                if ($y > 0) $yearsMap[$y] = ($yearsMap[$y] ?? 0) + 1;
                $st = strtolower(trim($d['status'] ?? 'pending'));
                if ($st === 'approved' || $st === 'published') $approved++;
                elseif (in_array($st, ['revised', 'waiting_for_revision'], true)) $revised++;
                else $pending++;
            }
            $chartYears = ['labels' => array_keys($yearsMap), 'counts' => array_values($yearsMap)];
            $chartStatus = ['labels' => ['Pending', 'Disetujui', 'Revisi'], 'counts' => [$pending, $approved, $revised]];
            $latest = $myDatasets;
            usort($latest, function ($a, $b) {
                return intval($b['id']) <=> intval($a['id']);
            });
            $latest = array_slice($latest, 0, 5);

            
            
            
            
            $statusItems = $model->statusNotificationsForUser($ownerId);
            $logModel = new Log($this->pdo);
            $notifications = [];
            foreach ($statusItems as $row) {
                $st = strtolower(trim((string)($row['status'] ?? '')));
                $action = $st === 'approved' ? 'dataset_approve' : 'dataset_revise';
                $notifications[] = [
                    'title' => $row['title'],
                    'status' => $st,
                    'note' => $logModel->latestNoteForDataset($row['id'], [$action]),
                    'created_at' => $row['updated_at'],
                ];
            }
            
            
            
            $deadlineModel = new Deadline($this->pdo);
            $deadlineNotifications = $deadlineModel->notificationItems($_SESSION['user']['role'], $ownerId);

            // $stats sudah berisi SEMUA jenis metrik (bawaan + custom) dari
            // getStats(); digabung dulu supaya jenis Data Cepat baru ikut
            // terbawa ke dashboard produsen, baru ditambahi field non-metrik.
            $producerStats = array_merge($stats, [
                'total_my' => $totalMy,
                'pending' => $pending,
                'approved' => $approved,
                'revised' => $revised,
            ]);
            return $this->render('admin/producer_dashboard', array_merge([
                'stats' => $producerStats,
                'latest' => $latest,
                'chartYears' => $chartYears,
                'chartStatus' => $chartStatus,
                'userName' => $_SESSION['user']['name'] ?? '',
                'notifications' => $notifications,
                'deadlineNotifications' => $deadlineNotifications,
            ], $yearCtx));
        }
        return $this->render('admin/dashboard', array_merge(['stats' => $stats], $yearCtx));
    }
    public function catalog()
    {
        $model = new Dataset($this->pdo);
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $datasets = $model->all($search, '', '');
        if ($category !== '') {
            $datasets = array_values(array_filter($datasets, function ($d) use ($model, $category) {
                return $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null) === $category;
            }));
        }

        // Buang versi archived & untuk tahun yang sama selalu ambil versi terbaru (id terbesar)
        $latestByKey = [];
        foreach ($datasets as $d) {
            if (strtolower(trim((string)($d['status'] ?? ''))) === 'archived') {
                continue;
            }
            $lingkup = $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null);
            $title = trim((string)($d['title'] ?? ''));
            $year = intval($d['tahun_data'] ?? $d['year'] ?? 0);
            $key = $lingkup . '||' . $title . '||' . $year;
            if (!isset($latestByKey[$key]) || intval($d['id'] ?? 0) > intval($latestByKey[$key]['id'] ?? 0)) {
                $latestByKey[$key] = $d;
            }
        }
        $datasets = array_values($latestByKey);

        $grouped = $model->groupByLingkupTitle($datasets);
        return $this->render('catalog/index', ['grouped' => $grouped, 'search' => $search, 'category' => $category]);
    }
    public function producerRevisions()
    {
        $userId = intval($_SESSION['user']['id'] ?? 0);
        $allowedLingkup = DatasetPermission::allowedLingkupForSession($_SESSION['user'] ?? []);
        $revModel = new Revision($this->pdo);
        $activeRevisions = $revModel->getActiveRevisions($userId, $allowedLingkup);
        $planModel = new Plan($this->pdo);
        $activeRevisions = array_merge($activeRevisions, $planModel->revisionRows($allowedLingkup));
        usort($activeRevisions, function ($a, $b) { return strcmp((string)$b['created_at'], (string)$a['created_at']); });
        $revisionHistory = $revModel->getRevisionHistory($userId, $allowedLingkup);
        return $this->render('producer/revisions', ['activeRevisions' => $activeRevisions, 'revisionHistory' => $revisionHistory]);
    }
    public function feedbacks()
    {
        if (!isset($_SESSION['user']['role'])) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $role = strtolower(trim($_SESSION['user']['role']));
        if (!in_array($role, ['super_admin', 'verifikator', 'produsen_data', 'produsen', 'pimpinan'])) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $feedbackModel = new Feedback($this->pdo);
        if ($role === 'pimpinan') {
            $feedbacks = $feedbackModel->sentByUser($_SESSION['user']['id'], $q);
        } else {
            $allowedLingkup = DatasetPermission::allowedLingkupForSession($_SESSION['user']);
            $userDivisi = $_SESSION['user']['divisi'] ?? null;
            $feedbacks = $feedbackModel->receivedByRole($role, $_SESSION['user']['id'] ?? null, $q, $allowedLingkup, $userDivisi);
        }
        $responses = [];
        foreach ($feedbacks as $fb) {
            $responses[$fb['id']] = $feedbackModel->getResponses($fb['id']);
        }
        $datasetModel = new Dataset($this->pdo);
        $allDatasets = $datasetModel->all();
        foreach ($allDatasets as &$ds) {
            $ds['target_divisi'] = $datasetModel->resolveDivisiKey($ds['title'] ?? '', $ds['category'] ?? '', $ds['owner_divisi'] ?? null);
        }
        unset($ds);

        // Riwayat permohonan unduhan hanya ditampilkan kepada Super Admin.
        // Data ini berasal dari tabel yang sudah digunakan oleh alur formulir unduhan/email feedback.
        $downloadHistory = [];
        $downloadHistoryError = null;
        if ($role === 'super_admin') {
            try {
                $like = '%' . $q . '%';
                $historyStmt = $this->pdo->prepare(
                    "SELECT q.id, q.dataset_id, q.source_type, q.publication_id,
                            q.recipient_name, q.pekerjaan, q.instansi,
                            q.recipient_email, q.keperluan, q.tujuan_penggunaan, q.files_json,
                            q.downloaded_at, q.scheduled_at, q.status, q.sent_at,
                            d.title AS dataset_title,
                            pb.title AS publication_title
                     FROM download_feedback_queue q
                     LEFT JOIN datasets d ON d.id = q.dataset_id
                     LEFT JOIN policy_briefs pb ON pb.id = q.publication_id
                     WHERE (? = ''
                        OR q.recipient_name LIKE ?
                        OR q.recipient_email LIKE ?
                        OR q.instansi LIKE ?
                        OR q.pekerjaan LIKE ?
                        OR q.keperluan LIKE ?
                        OR q.tujuan_penggunaan LIKE ?
                        OR d.title LIKE ?
                        OR pb.title LIKE ?
                        OR q.files_json LIKE ?)
                     ORDER BY q.downloaded_at DESC, q.id DESC
                     LIMIT 500"
                );
                $historyStmt->execute([
                    $q, $like, $like, $like, $like, $like, $like, $like, $like, $like
                ]);
                $downloadHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $downloadHistoryError = 'Riwayat unduhan belum dapat dimuat. Pastikan tabel download_feedback_queue tersedia.';
                error_log('[SATRIA feedback download history] ' . $e->getMessage());
            }
        }

        return $this->render('admin/feedbacks', [
            'feedbacks' => $feedbacks,
            'q' => $q,
            'role' => $role,
            'responses' => $responses,
            'allDatasets' => $allDatasets,
            'downloadHistory' => $downloadHistory,
            'downloadHistoryError' => $downloadHistoryError,
        ]);
    }
    public function markFeedbackRead()
    {
        if (!isset($_SESSION['user']['role'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $feedbackModel = new Feedback($this->pdo);
            $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
            $canMark = true;
            if (in_array($role, ['produsen', 'produsen_data'])) {
                $fb = $feedbackModel->findWithDataset($id);
                $dataset = $fb ? [
                    'title' => $fb['dataset_title'],
                    'category' => $fb['dataset_category'],
                    'user_id' => $fb['dataset_user_id'],
                    'owner_divisi' => $fb['dataset_owner_divisi'],
                ] : null;
                $canMark = DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user']);
            }
            if ($canMark) {
                $feedbackModel->markRead($id, $_SESSION['user']['role'], $_SESSION['user']['id'] ?? null);
            }
        }
        header('Location: index.php?route=feedbacks');
        exit;
    }
    public function replyFeedback()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if (!in_array($role, ['produsen_data', 'produsen'])) {
            header('Location: index.php?route=feedbacks');
            exit;
        }
        $id = intval($_POST['id'] ?? 0);
        $replyMessage = trim($_POST['reply_message'] ?? '');
        if ($id > 0 && $replyMessage !== '') {
            $feedbackModel = new Feedback($this->pdo);
            $fb = $feedbackModel->findWithDataset($id);
            $dataset = $fb ? [
                'title' => $fb['dataset_title'],
                'category' => $fb['dataset_category'],
                'user_id' => $fb['dataset_user_id'],
                'owner_divisi' => $fb['dataset_owner_divisi'],
            ] : null;
            if (DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user'])) {
                $feedbackModel->reply($id, $_SESSION['user']['id'], $replyMessage);
                $log = new Log($this->pdo);
                $log->create($_SESSION['user']['id'], 'feedback_reply', "feedback:" . $id . "\n" . $replyMessage);
            }
        }
        header('Location: index.php?route=feedbacks');
        exit;
    }
    public function sendFeedback()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if ($role !== 'pimpinan') {
            header('Location: index.php?route=feedbacks');
            exit;
        }
        $datasetId = intval($_POST['dataset_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $divisi = null;
        if ($datasetId > 0) {
            $datasetModel = new Dataset($this->pdo);
            $dataset = $datasetModel->find($datasetId);
            if ($dataset) {
                $ownerDivisi = null;
                if (!empty($dataset['user_id'])) {
                    $userModel = new User($this->pdo);
                    $owner = $userModel->find(intval($dataset['user_id']));
                    $ownerDivisi = $owner['divisi'] ?? null;
                }
                $divisi = $datasetModel->resolveDivisiKey($dataset['title'] ?? '', $dataset['category'] ?? '', $ownerDivisi);
            }
        }
        if ($datasetId <= 0 || $message === '' || $divisi === null) {
            header('Location: index.php?route=feedbacks&err=1');
            exit;
        }
        $feedbackModel = new Feedback($this->pdo);
        $feedbackModel->create($datasetId, $_SESSION['user']['id'], 'produsen_data', $message, $divisi);
        $log = new Log($this->pdo);
        $log->create($_SESSION['user']['id'], 'feedback_send', "dataset:$datasetId\n$message");
        header('Location: index.php?route=feedbacks&ok=1');
        exit;
    }
    public function sendFeedbackResponse()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $feedbackId = intval($_POST['feedback_id'] ?? 0);
        $message = trim($_POST['response_message'] ?? '');
        if ($feedbackId > 0 && $message !== '') {
            $feedbackModel = new Feedback($this->pdo);
            $feedbackModel->addResponse($feedbackId, $_SESSION['user']['id'], $message);
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'feedback_response', "feedback:$feedbackId\n$message");
        }
        header('Location: index.php?route=feedbacks');
        exit;
    }
    /**
     * Ekspor riwayat unduhan dataset ke Excel (.xlsx).
     * Aksi ini khusus Super Admin dan tidak mengubah data maupun antrean email.
     */
    public function exportDownloadHistory()
    {
        $role = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
        if ($role !== 'super_admin') {
            http_response_code(403);
            echo 'Anda tidak memiliki akses untuk mengekspor riwayat unduhan.';
            exit;
        }

        $vendor = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($vendor)) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Ekspor Excel membutuhkan PhpSpreadsheet. Jalankan: composer install';
            exit;
        }
        require_once $vendor;
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'PhpSpreadsheet belum terpasang. Jalankan: composer install';
            exit;
        }

        $isSelectedExport = isset($_POST['export_selected']);
        $selectedIds = $isSelectedExport ? ($_POST['download_ids'] ?? []) : [];
        if (!is_array($selectedIds)) $selectedIds = [];
        $selectedIds = array_values(array_unique(array_filter(array_map('intval', $selectedIds), function ($id) {
            return $id > 0;
        })));

        try {
            $sql = "SELECT q.id, q.dataset_id, q.source_type, q.publication_id,
                           q.recipient_name, q.recipient_email, q.instansi, q.pekerjaan,
                           q.keperluan, q.tujuan_penggunaan, q.files_json,
                           q.downloaded_at, q.scheduled_at, q.status, q.sent_at,
                           d.title AS dataset_title, pb.title AS publication_title
                    FROM download_feedback_queue q
                    LEFT JOIN datasets d ON d.id = q.dataset_id
                    LEFT JOIN policy_briefs pb ON pb.id = q.publication_id";

            if ($selectedIds) {
                $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
                $sql .= " WHERE q.id IN ($placeholders)";
            }
            $sql .= ' ORDER BY q.downloaded_at DESC, q.id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($selectedIds ?: []);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('[SATRIA export download history] ' . $e->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Riwayat unduhan gagal dibaca. Tidak ada data yang diubah.';
            exit;
        }

        if ($isSelectedExport && !$selectedIds) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Pilih minimal satu riwayat unduhan terlebih dahulu.';
            exit;
        }

        if ($isSelectedExport && !$rows) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Data unduhan yang dipilih tidak ditemukan.';
            exit;
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Unduhan');
        $headers = [
            'Nama', 'Email', 'Instansi', 'Pekerjaan', 'Kategori Unduhan', 'Dataset / Publikasi',
            'File yang Diunduh', 'Waktu Unduh', 'Jadwal Email Feedback',
            'Keperluan Pengunduhan', 'Tujuan Penggunaan Data',
            'Status Email Feedback', 'Waktu Email Terkirim'
        ];
        $sheet->fromArray($headers, null, 'A1');

        $statusLabels = [
            'pending' => 'Menunggu jadwal',
            'processing' => 'Sedang diproses',
            'sent' => 'Email terkirim',
            'failed' => 'Pengiriman gagal',
        ];
        $rowNumber = 2;
        foreach ($rows as $row) {
            $files = json_decode((string)($row['files_json'] ?? '[]'), true);
            if (!is_array($files)) $files = [];
            $files = array_values(array_filter(array_map(function ($file) {
                return basename((string)$file);
            }, $files), function ($file) { return $file !== ''; }));

            $sourceType = strtolower(trim((string)($row['source_type'] ?? 'catalog')));
            $isPublication = $sourceType === 'publication';
            $documentId = $isPublication ? (int)($row['publication_id'] ?? 0) : (int)($row['dataset_id'] ?? 0);
            $documentTitle = $isPublication
                ? (string)($row['publication_title'] ?? ('Publikasi #' . $documentId))
                : (string)($row['dataset_title'] ?? ('Dataset #' . $documentId));

            $values = [
                (string)($row['recipient_name'] ?? ''),
                (string)($row['recipient_email'] ?? ''),
                (string)($row['instansi'] ?? ''),
                (string)($row['pekerjaan'] ?? ''),
                $isPublication ? 'Publikasi' : 'Katalog Data',
                $documentTitle,
                implode("\n", $files),
                (string)($row['downloaded_at'] ?? ''),
                (string)($row['scheduled_at'] ?? ''),
                (string)($row['keperluan'] ?? ''),
                (string)($row['tujuan_penggunaan'] ?? ''),
                $statusLabels[strtolower((string)($row['status'] ?? ''))] ?? 'Tidak diketahui',
                (string)($row['sent_at'] ?? ''),
            ];
            foreach ($values as $columnIndex => $value) {
                $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1) . $rowNumber;
                $sheet->setCellValueExplicit($cellCoordinate, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $rowNumber++;
        }

        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->getStyle('A1:M1')->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');
        foreach (range('A', 'M') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('G')->setWidth(38);
        $sheet->getColumnDimension('K')->setWidth(40);
        $sheet->getStyle('G2:G' . max(2, $rowNumber - 1))->getAlignment()->setWrapText(true);
        $sheet->getStyle('K2:K' . max(2, $rowNumber - 1))->getAlignment()->setWrapText(true);

        $filename = $isSelectedExport ? 'riwayat_unduhan_terpilih.xlsx' : 'riwayat_unduhan_semua.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

    public function exportCatalogCsv()
    {
        $model = new Dataset($this->pdo);
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $rows = $model->all($search, $category);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="katalog_data.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Judul', 'Kategori', 'Tahun', 'Instansi', 'Peneliti', 'Lokasi']);
        foreach ($rows as $r) {
            fputcsv($out, [
                (string)($r['title'] ?? ''),
                (string)($r['category'] ?? ''),
                (string)($r['year'] ?? ''),
                (string)($r['agency'] ?? ''),
                (string)($r['researcher'] ?? ''),
                (string)($r['location'] ?? ''),
            ]);
        }
        fclose($out);
        exit;
    }
    public function exportCatalogPdf()
    {
        $model = new Dataset($this->pdo);
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $rows = $model->all($search, $category);
        $html = '<h3 style="margin:0 0 8px 0;font-family:Arial">Katalog Data</h3>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family:Arial;font-size:12px;border-collapse:collapse">';
        $html .= '<thead><tr style="background:#f1f5f9"><th>Judul</th><th>Kategori</th><th>Tahun</th><th>Instansi</th><th>Peneliti</th><th>Lokasi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr><td>' . htmlspecialchars($r['title'] ?? '') . '</td><td>' . htmlspecialchars($r['category'] ?? '') . '</td><td>' . htmlspecialchars($r['year'] ?? '') . '</td><td>' . htmlspecialchars($r['agency'] ?? '') . '</td><td>' . htmlspecialchars($r['researcher'] ?? '') . '</td><td>' . htmlspecialchars($r['location'] ?? '') . '</td></tr>';
        }
        $html .= '</tbody></table>';
        $vendor = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($vendor)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Fitur PDF membutuhkan Dompdf. Jalankan: <code>composer require dompdf/dompdf</code>.</div>';
            echo $html;
            exit;
        }
        require_once $vendor;
        try {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream('katalog_data.pdf', ['Attachment' => true]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Gagal membuat PDF: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo $html;
            exit;
        }
    }
    public function exportCatalogDoc()
    {
        $model = new Dataset($this->pdo);
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $rows = $model->all($search, $category);
        $html = '<html><head><meta charset="UTF-8"><title>Katalog Data</title></head><body>';
        $html .= '<h3 style="margin:0 0 8px 0;font-family:Arial">Katalog Data</h3>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family:Arial;font-size:12px;border-collapse:collapse">';
        $html .= '<thead><tr style="background:#f1f5f9"><th>Judul</th><th>Kategori</th><th>Tahun</th><th>Instansi</th><th>Peneliti</th><th>Lokasi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr><td>' . htmlspecialchars($r['title'] ?? '') . '</td><td>' . htmlspecialchars($r['category'] ?? '') . '</td><td>' . htmlspecialchars($r['year'] ?? '') . '</td><td>' . htmlspecialchars($r['agency'] ?? '') . '</td><td>' . htmlspecialchars($r['researcher'] ?? '') . '</td><td>' . htmlspecialchars($r['location'] ?? '') . '</td></tr>';
        }
        $html .= '</tbody></table></body></html>';
        header('Content-Type: application/msword; charset=utf-8');
        header('Content-Disposition: attachment; filename="katalog_data.doc"');
        echo $html;
        exit;
    }
    public function exportDatasetPdf()
    {
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">ID dataset tidak valid.</div>';
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Dataset tidak ditemukan.</div>';
            exit;
        }
        if (!isset($_SESSION['user']) || !DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user'])) {
            http_response_code(403);
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Anda tidak memiliki akses untuk mengunduh data ini.</div>';
            exit;
        }
        $file = trim((string)($dataset['file_path'] ?? ''));
        if ($file === '') {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">File dataset tidak tersedia.</div>';
            exit;
        }
        $path = UPLOAD_DATASETS_PATH . '/' . $file;
        if (!file_exists($path)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">File dataset tidak ditemukan.</div>';
            exit;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $title = htmlspecialchars((string)($dataset['title'] ?? 'Dataset'));
        $category = htmlspecialchars((string)($dataset['category'] ?? ''));
        $year = htmlspecialchars((string)($dataset['year'] ?? ''));
        $rows = [];
        $header = [];
        $limitRows = 200;
        if ($ext === 'csv') {
            $fh = fopen($path, 'r');
            if ($fh !== false) {
                $header = fgetcsv($fh) ?: [];
                $header = array_map(function ($h) {
                    return trim((string)$h);
                }, $header);
                $count = 0;
                while ($count < $limitRows && ($r = fgetcsv($fh)) !== false) {
                    $rows[] = $r;
                    $count++;
                }
                fclose($fh);
            }
        } elseif (in_array($ext, ['xls', 'xlsx'])) {
            $vendor = __DIR__ . '/../vendor/autoload.php';
            if (file_exists($vendor)) {
                require_once $vendor;
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
                    $reader->setReadDataOnly(true);
                    $spreadsheet = $reader->load($path);
                    $sheet = $spreadsheet->getSheet(0);
                    $data = $sheet ? $sheet->toArray(null, true, true, false) : [];
                    if ($data && count($data) > 0) {
                        $header = array_map(function ($h) {
                            return trim((string)$h);
                        }, $data[0]);
                        $rows = array_slice($data, 1, $limitRows);
                    }
                } catch (Throwable $e) {
                    $header = [];
                    $rows = [];
                }
            }
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Format file tidak didukung untuk PDF.</div>';
            exit;
        }
        $html = '<h3 style="margin:0 0 8px 0;font-family:Arial">Dataset</h3>';
        $html .= '<div style="font-family:Arial;font-size:12px;margin:0 0 10px 0">Judul: <strong>' . $title . '</strong><br>Kategori: ' . $category . '<br>Tahun: ' . $year . '</div>';
        $html .= '<div style="font-family:Arial;font-size:12px;margin:0 0 10px 0">Data ditampilkan maksimal ' . intval($limitRows) . ' baris.</div>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family:Arial;font-size:11px;border-collapse:collapse">';
        if ($header) {
            $html .= '<thead><tr style="background:#f1f5f9">';
            foreach ($header as $h) {
                $html .= '<th>' . htmlspecialchars((string)$h) . '</th>';
            }
            $html .= '</tr></thead>';
        }
        $html .= '<tbody>';
        foreach ($rows as $r) {
            $html .= '<tr>';
            foreach ((array)$r as $cell) {
                $html .= '<td>' . htmlspecialchars((string)$cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        $vendor = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($vendor)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Fitur PDF membutuhkan Dompdf. Jalankan: <code>composer require dompdf/dompdf</code>.</div>';
            echo $html;
            exit;
        }
        require_once $vendor;
        if (!class_exists(\Dompdf\Dompdf::class)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Fitur PDF membutuhkan Dompdf. Jalankan: <code>composer require dompdf/dompdf</code>.</div>';
            echo $html;
            exit;
        }
        try {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream('dataset_' . $id . '.pdf', ['Attachment' => true]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Gagal membuat PDF.</div>';
            echo $html;
            exit;
        }
    }
    public function exportDatasetMetaPdf()
    {
        $id = intval($_GET['id'] ?? 0);
        $inline = isset($_GET['inline']) && ($_GET['inline'] === '1' || strtolower($_GET['inline']) === 'true');
        if ($id <= 0) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">ID dataset tidak valid.</div>';
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Dataset tidak ditemukan.</div>';
            exit;
        }
        if (!isset($_SESSION['user']) || !DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user'])) {
            http_response_code(403);
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Anda tidak memiliki akses untuk mengunduh data ini.</div>';
            exit;
        }
        $meta = trim((string)($dataset['metadata_path'] ?? ''));
        $path = $meta !== '' ? (UPLOAD_DATASETS_PATH . '/' . $meta) : '';
        if ($path === '' || !file_exists($path)) {
            $fallback = trim((string)($dataset['file_path'] ?? ''));
            if ($fallback !== '') {
                $fallbackPath = UPLOAD_DATASETS_PATH . '/' . $fallback;
                if (file_exists($fallbackPath)) {
                    $path = $fallbackPath;
                }
            }
        }
        if ($path === '' || !file_exists($path)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Dokumen tidak tersedia.</div>';
            exit;
        }
        if (!file_exists($path)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Dokumen metadata tidak ditemukan.</div>';
            exit;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['doc', 'docx'])) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Format dokumen tidak didukung untuk PDF.</div>';
            exit;
        }
        $vendor = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($vendor)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Fitur PDF membutuhkan PhpWord dan Dompdf. Jalankan: <code>composer require phpoffice/phpword dompdf/dompdf</code>.</div>';
            exit;
        }
        require_once $vendor;
        if (!class_exists(\Dompdf\Dompdf::class)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Fitur PDF membutuhkan PhpWord dan Dompdf. Jalankan: <code>composer require phpoffice/phpword dompdf/dompdf</code>.</div>';
            exit;
        }
        $title = htmlspecialchars((string)($dataset['title'] ?? 'Dokumen'));
        
        
        
        
        
        $signature = @file_get_contents($path, false, null, 0, 8);
        $isZipBased = $signature !== false && substr($signature, 0, 4) === "PK\x03\x04";

        try {
            if ($ext === 'doc' && !$isZipBased) {
                
                
                
                $antiwordPath = trim((string)@shell_exec('which antiword 2>/dev/null'));
                if ($antiwordPath === '') {
                    header('Content-Type: text/html; charset=utf-8');
                    echo '<div style="font-family:Arial">Dokumen ini adalah file .doc format lama. Konversi ke PDF membutuhkan antiword yang belum terpasang di server. Hubungi admin untuk memasang antiword (<code>apt-get install antiword</code>).</div>';
                    exit;
                }
                $escapedPath = escapeshellarg($path);
                $text = @shell_exec($antiwordPath . ' ' . $escapedPath . ' 2>&1');
                if ($text === null || trim($text) === '') {
                    throw new \RuntimeException('antiword gagal mengekstrak teks dari file .doc (output kosong)');
                }
                $bodyHtml = '<pre style="white-space:pre-wrap;font-family:Arial,sans-serif;font-size:12px;">'
                    . htmlspecialchars($text) . '</pre>';
                $html = '<h3 style="margin:0 0 8px 0;font-family:Arial">Dokumen: ' . $title . '</h3>' . $bodyHtml;
            } else {
                
                if (!class_exists(\PhpOffice\PhpWord\IOFactory::class)) {
                    header('Content-Type: text/html; charset=utf-8');
                    echo '<div style="font-family:Arial">Fitur PDF membutuhkan PhpWord dan Dompdf. Jalankan: <code>composer require phpoffice/phpword dompdf/dompdf</code>.</div>';
                    exit;
                }
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($path);
                $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
                ob_start();
                $writer->save('php://output');
                $html = ob_get_clean();
                $html = '<h3 style="margin:0 0 8px 0;font-family:Arial">Dokumen: ' . $title . '</h3>' . $html;
            }
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            if ($inline) {
                header('Content-Type: application/pdf');
                echo $dompdf->output();
                exit;
            }
            $dompdf->stream('dataset_' . $id . '_dokumen.pdf', ['Attachment' => true]);
            exit;
        } catch (\Throwable $e) {
            error_log('exportDatasetMetaPdf gagal (dataset_id=' . $id . ', path=' . $path . '): ' . $e->getMessage());
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Gagal mengonversi dokumen .' . htmlspecialchars($ext) . ' ke PDF.</div>';
            exit;
        }
    }
    // Halaman pengaturan "Kelola Data Cepat Dashboard" (khusus super_admin):
    // memilih jenis metrik mana saja yang tampil sebagai kartu KPI di
    // dashboard (publik/admin/produsen), termasuk jenis custom yang baru
    // dibuat dari form dataset, dan mengatur urutannya.
    public function metricSettings()
    {
        $allMeta = Dataset::dashboardMetricMeta();
        $visibleMeta = Dataset::dashboardMetricMetaVisible();
        $visibleKeys = array_keys($visibleMeta);
        // Jenis yang belum pernah dipilih/disembunyikan ditaruh di akhir daftar.
        $hiddenKeys = array_diff(array_keys($allMeta), $visibleKeys);

        // Ambil total nilai angka saat ini untuk setiap jenis Data Cepat
        $dm = new DatasetMetric($this->pdo);
        $metricValues = [];
        foreach (array_keys($allMeta) as $key) {
            $metricValues[$key] = $dm->sumByType($key);
        }

        return $this->render('admin/dashboard_metrics_settings', [
            'allMeta' => $allMeta,
            'visibleKeys' => $visibleKeys,
            'hiddenKeys' => array_values($hiddenKeys),
            'metricValues' => $metricValues,
        ]);
    }

    public function saveMetricSettings()
    {
        if (!empty($_POST['add_metric_type'])) {
            $this->addMetricType();
            return;
        }
        if (!empty($_POST['rename_metric'])) {
            $key = trim((string)($_POST['metric_key'] ?? ''));
            $newLabel = trim((string)($_POST['new_label'] ?? ''));
            if ($key !== '' && $newLabel !== '') {
                Dataset::renameMetricType($key, $newLabel);
                header('Location: index.php?route=dashboard_metrics&saved=1');
                exit;
            }
            header('Location: index.php?route=dashboard_metrics&error_msg=' . rawurlencode('Nama baru tidak boleh kosong'));
            exit;
        }
        if (!empty($_POST['delete_metric'])) {
            $key = trim((string)($_POST['metric_key'] ?? ''));
            if ($key !== '') {
                Dataset::deleteMetricType($key);
                header('Location: index.php?route=dashboard_metrics&saved=1');
                exit;
            }
        }
        if (!empty($_POST['reset_all'])) {
            Dataset::resetDashboardMetricVisibility();
            header('Location: index.php?route=dashboard_metrics&saved=1');
            exit;
        }
        
        // Simpan nilai angka Data Cepat langsung (mendukung koma/titik desimal)
        if (isset($_POST['metric_values']) && is_array($_POST['metric_values'])) {
            $stmtDel = $this->pdo->prepare('DELETE FROM dataset_metrics WHERE metric_type = ?');
            $stmtIns = $this->pdo->prepare('INSERT INTO dataset_metrics (dataset_id, metric_type, metric_value) VALUES (?, ?, ?)');
            // Cari 1 dataset_id valid sebagai referensi relasi foreign key (jika ada)
            $defaultDatasetId = (int)$this->pdo->query('SELECT id FROM datasets ORDER BY id DESC LIMIT 1')->fetchColumn();

            foreach ($_POST['metric_values'] as $mKey => $rawVal) {
                $mKey = trim((string)$mKey);
                if ($mKey === '') continue;
                // Normalisasi koma menjadi titik (mis. "3,91" -> "3.91")
                $normalized = str_replace(',', '.', trim((string)$rawVal));
                if ($normalized === '' || !is_numeric($normalized)) continue;
                $numVal = round((float)$normalized, 4);
                if ($numVal < 0) continue;

                // Timpa nilai lama untuk jenis metrik ini agar totalnya sama persis dengan input admin
                $stmtDel->execute([$mKey]);
                if ($defaultDatasetId > 0) {
                    $stmtIns->execute([$defaultDatasetId, $mKey, $numVal]);
                }
            }
        }

        $selected = $_POST['metric_keys'] ?? [];
        if (!is_array($selected)) $selected = [$selected];
        Dataset::saveDashboardMetricVisibility($selected);
        header('Location: index.php?route=dashboard_metrics&saved=1');
        exit;
    }

    // Form "Tambah Data Cepat Baru" di halaman Kelola Data Cepat Dashboard.
    // Admin mengisi nama jenis, lalu memilih SUMBER ikon:
    //  - 'builtin' -> pilih dari daftar ikon Bootstrap Icons yang sudah
    //    disediakan program sendiri (Dataset::builtinMetricIconChoices()).
    //  - 'upload'  -> unggah file gambar ikon sendiri (png/jpg/svg/webp),
    //    disimpan ke uploads/metric_icons/ dan path-nya disimpan sebagai ikon.
    public function addMetricType()
    {
        $redirect = 'index.php?route=dashboard_metrics';
        $label = trim((string)($_POST['new_metric_label'] ?? ''));
        if ($label === '') {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Nama jenis Data Cepat wajib diisi'));
            exit;
        }

        // Logika olah ikon (builtin vs upload) dipusatkan di
        // Dataset::resolveMetricIconInput() supaya sama persis dengan yang
        // dipakai form Tambah/Ubah Dataset saat membuat jenis Data Cepat
        // baru dari sana (lihat DatasetController::parseMetricPairs()).
        $iconResult = Dataset::resolveMetricIconInput(
            $_POST['new_metric_icon_source'] ?? 'builtin',
            $_POST['new_metric_icon_builtin'] ?? '',
            $_FILES['new_metric_icon_file'] ?? null
        );
        if ($iconResult['error']) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode($iconResult['error']));
            exit;
        }

        $key = Dataset::addCustomMetricType($label, $iconResult['icon'], null, $iconResult['icon_type']);
        if (!$key) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Gagal menambah jenis Data Cepat, coba nama lain'));
            exit;
        }

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dashboard_metric_type_add', $label . ' (' . $key . ')');
        }

        header('Location: ' . $redirect . '&saved=1&added=1');
        exit;
    }

    public function stats()
    {
        $yearCtx = $this->resolveYearContext();
        $stats = $this->getStats($yearCtx['selectedYear']);
        return $this->render('dashboard/public_dashboard', array_merge(['stats' => $stats], $yearCtx));
    }
    public function about()
    {
        return $this->render('static/about');
    }
    public function contact()
    {
        return $this->render('static/contact');
    }
    public function contactSubmit()
    {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($name && $email && $subject && $message) {
            $details = "From: $name <$email>\nSubject: $subject\nMessage: $message";
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'] ?? null, 'contact_message', $details);
            header('Location: index.php?route=contact&sent=1');
            exit;
        }
        header('Location: index.php?route=contact&error=1');
        exit;
    }
    
    
    
    
    
    
    
    
    
    private function getStats($year = null)
    {
        $stats = [];
        foreach (array_keys(Dataset::dashboardMetricOptions()) as $type) {
            $stats[$type] = $this->sumMetric($type, $year);
        }
        return $stats;
    }
    private function sumMetric($metricType, $year = null)
    {
        $dm = new DatasetMetric($this->pdo);
        if ($year !== null) {
            return $dm->sumByTypeYear($metricType, $year);
        }
        return $dm->sumByType($metricType);
    }

    
    
    
    
    
    
    // Default filter tahun di dashboard adalah "Gabungan Semua Tahun"
    // (selectedYear = null), BUKAN tahun terbaru yang punya data. Sebelumnya
    // default ke tahun terbaru menyebabkan kartu KPI terlihat kosong/hilang
    // kalau dataset yang baru dibuat kebetulan bertahun beda dari mayoritas
    // dataset lama (mis. dataset lama tahun 2025, dataset baru tahun 2026 ->
    // dashboard otomatis pindah ke 2026 dan kartu lain jadi "-" seolah data
    // hilang, padahal cuma tidak cocok filter tahun aktif).
    // User tetap bisa memilih tahun tertentu lewat dropdown "Tahun Data
    // Cepat"; pilihan itu dihormati dan disimpan di parameter ?year=.
    private function resolveYearContext()
    {
        $dm = new DatasetMetric($this->pdo);
        $availableYears = $dm->availableYears();
        $param = $_GET['year'] ?? null;
        if ($param !== null && $param !== '' && $param !== 'all' && in_array(intval($param), $availableYears, true)) {
            $selectedYear = intval($param);
        } else {
            // Termasuk saat $param === 'all' ATAU saat belum ada pilihan
            // sama sekali (kunjungan pertama ke dashboard).
            $selectedYear = null;
        }
        return ['availableYears' => $availableYears, 'selectedYear' => $selectedYear];
    }
}
