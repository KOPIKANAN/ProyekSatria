<?php
session_start();

// Token CSRF khusus formulir permohonan unduhan katalog publik.
if (empty($_SESSION['download_request_csrf'])) {
    $_SESSION['download_request_csrf'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';

// Catat kunjungan harian (1 kali per sesi per hari, abaikan request API)
$currentRouteCheck = isset($_GET['route']) ? trim($_GET['route']) : 'home';
if (strpos($currentRouteCheck, 'api/') !== 0 && session_id() !== '') {
    try {
        $visitStmt = $pdo->prepare(
            "INSERT IGNORE INTO site_visits (visit_date, session_id, user_id, created_at)
             VALUES (CURDATE(), ?, ?, NOW())"
        );
        $visitStmt->execute([
            session_id(),
            isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null
        ]);
    } catch (\Throwable $e) {
        // Abaikan jika gagal agar halaman tetap tampil normal
    }
}

spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/controllers/' . $class . '.php',
        __DIR__ . '/models/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

$route = isset($_GET['route']) ? trim($_GET['route']) : 'home';
$method = $_SERVER['REQUEST_METHOD'];

function requireAuth($roles = [])
{
    if (!isset($_SESSION['user'])) {
        header('Location: index.php?route=login');
        exit;
    }
    if ($roles && !in_array($_SESSION['user']['role'], $roles)) {
        header('Location: index.php?route=dashboard');
        exit;
    }
}

// Direktori di luar uploads/datasets yang boleh diakses lewat route preview/download/download_word_pdf.
// Berisi template publik dan file Guide Book (baik file bawaan di assets/pdf maupun hasil upload
// admin di uploads/guidebook) yang memang tidak berisi data rahasia.
function publicDownloadWhitelistDirs()
{
    return [
        realpath(__DIR__ . '/assets/templates'),
        realpath(__DIR__ . '/assets/pdf'),
        realpath(UPLOAD_GUIDEBOOK_PATH),
    ];
}

// Guide Book sengaja didesain bisa dilihat publik dari halaman utama SEBELUM login
// (lihat views/public/home.php & views/admin/guidebook.php), baik itu file bawaan
// di assets/pdf maupun file hasil upload admin di uploads/guidebook. Fungsi ini
// dipakai untuk mengecualikan file Guide Book dari wajib-login di route preview/download.
function isPubliclyViewableFile($filePath)
{
    $publicDirs = array_filter([
        realpath(__DIR__ . '/assets/pdf'),
        realpath(UPLOAD_GUIDEBOOK_PATH),
    ]);
    foreach ($publicDirs as $dir) {
        if ($dir && strpos($filePath, $dir) === 0) {
            return true;
        }
    }
    return false;
}

// Menentukan path file fisik yang valid untuk diproses oleh route preview/download/download_word_pdf.
// Dulu route ini menerima kandidat "__DIR__ . '/' . $file" tanpa batasan direktori, sehingga file
// sensitif seperti .env atau config.php ikut bisa diakses. Sekarang kandidat di luar uploads/datasets
// dibatasi hanya ke folder whitelist di atas.
function resolveSecureDownloadPath($file)
{
    if ($file === '' || strpos($file, '..') !== false || strpos($file, '\\') !== false) {
        return null;
    }
    $uploadCandidate = realpath(UPLOAD_DATASETS_PATH . '/' . $file);
    if ($uploadCandidate && is_file($uploadCandidate) && strpos($uploadCandidate, realpath(UPLOAD_DATASETS_PATH)) === 0) {
        return $uploadCandidate;
    }
    $rootCandidate = realpath(__DIR__ . '/' . $file);
    if ($rootCandidate && is_file($rootCandidate)) {
        foreach (publicDownloadWhitelistDirs() as $dir) {
            if ($dir && strpos($rootCandidate, $dir) === 0) {
                return $rootCandidate;
            }
        }
    }
    return null;
}

// Otorisasi akses ke file yang di-resolve resolveSecureDownloadPath().
// - Wajib login.
// - File dataset (di dalam uploads/datasets): dicek per-divisi lewat DatasetPermission::canAccessFile
//   (super_admin, pimpinan, verifikator = akses semua; produsen/produsen_data = data divisinya saja).
// - File di folder whitelist publik (template): cukup login (tidak berisi data rahasia).
function authorizeSecureDownload($pdo, $filePath, $allowGuestPreview = false)
{
    if (isPubliclyViewableFile($filePath)) return true;
    if (!isset($_SESSION['user'])) {
        // Katalog dataset publik (route=catalog): pengunjung yang belum login tetap
        // boleh MELIHAT (preview) file di browser, supaya pengalamannya setara dengan
        // pengguna yang sudah login. Ini HANYA berlaku untuk aksi preview
        // ($allowGuestPreview = true, dikirim dari route 'preview'); aksi unduh
        // (route 'download') tetap wajib login seperti sebelumnya.
        return $allowGuestPreview;
    }
    $datasetsDir = realpath(UPLOAD_DATASETS_PATH);
    if ($datasetsDir && strpos($filePath, $datasetsDir) === 0) {
        return DatasetPermission::canAccessFile($pdo, $_SESSION['user'], basename($filePath));
    }
    // Di luar folder dataset, berarti sudah lolos whitelist folder publik pada resolveSecureDownloadPath().
    return true;
}

// Cek apakah file benar-benar terdaftar milik dataset tertentu di katalog publik.
function isCatalogDatasetFile($pdo, $datasetId, $file)
{
    $datasetId = (int)$datasetId;
    $file = trim((string)$file);
    if ($datasetId <= 0 || $file === '' || strpos($file, '..') !== false || strpos($file, '\\') !== false) {
        return false;
    }

    $base = basename($file);

    // Pastikan dataset sudah terverifikasi jika diakses publik (tanpa login)
    if (!isset($_SESSION['user'])) {
        $stPub = $pdo->prepare("SELECT 1 FROM datasets WHERE id = ? AND status IN ('approved', 'published') LIMIT 1");
        $stPub->execute([$datasetId]);
        if (!$stPub->fetchColumn()) {
            return false;
        }
    }

    // Pastikan dataset sudah terverifikasi jika diakses publik (tanpa login)
    if (!isset($_SESSION['user'])) {
        $stPub = $pdo->prepare("SELECT 1 FROM datasets WHERE id = ? AND status IN ('approved', 'published') LIMIT 1");
        $stPub->execute([$datasetId]);
        if (!$stPub->fetchColumn()) {
            return false;
        }
    }

    // 1. Cek di kolom utama tabel datasets
    $stmt = $pdo->prepare(
        'SELECT 1 FROM datasets
         WHERE id = ? AND (file_path = ? OR file_path = ? OR pdf_path = ? OR pdf_path = ? OR metadata_path = ? OR metadata_path = ?)
         LIMIT 1'
    );
    $stmt->execute([$datasetId, $file, $base, $file, $base, $file, $base]);
    if ($stmt->fetchColumn()) {
        return true;
    }

    // 2. Cek di tabel relasi file/pdf/doc dataset
    foreach (['dataset_files', 'dataset_pdfs', 'dataset_docs'] as $table) {
        try {
            $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE dataset_id = ? AND (file_path = ? OR file_path = ?) LIMIT 1");
            $stmt->execute([$datasetId, $file, $base]);
            if ($stmt->fetchColumn()) {
                return true;
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel tidak tersedia
        }
    }

    return false;
}

switch ($route) {
    case 'home':
        $controller = new DashboardController($pdo);
        echo $controller->publicHome();
        break;
    case 'dashboard':
        if (isset($_SESSION['user'])) {
            $controller = new DashboardController($pdo);
            echo $controller->adminDashboard();
        } else {
            $controller = new DashboardController($pdo);
            echo $controller->publicDashboard();
        }
        break;
    case 'login':
        $controller = new AuthController($pdo);
        if ($method === 'POST') {
            $controller->login();
        } else {
            echo $controller->loginForm();
        }
        break;
    case 'setup':
        $controller = new AuthController($pdo);
        if ($method === 'POST') {
            $controller->setup();
        } else {
            echo $controller->loginForm();
        }
        break;
    case 'logout':
        $controller = new AuthController($pdo);
        $controller->logout();
        break;
    case 'catalog':
        $controller = new DashboardController($pdo);
        echo $controller->catalog();
        break;
    case 'download_request':
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            echo 'Method Not Allowed';
            break;
        }
        $controller = new DownloadRequestController($pdo);
        $controller->handle();
        break;
    case 'feedbacks':
        checkRoles(['super_admin', 'verifikator', 'produsen_data', 'produsen', 'pimpinan']);
        $controller = new DashboardController($pdo);
        if ($method === 'POST' && (($_GET['action'] ?? '') === 'read')) {
            $controller->markFeedbackRead();
        } elseif ($method === 'POST' && (($_GET['action'] ?? '') === 'reply')) {
            $controller->replyFeedback();
        } elseif ($method === 'POST' && (($_GET['action'] ?? '') === 'send_feedback')) {
            $controller->sendFeedback();
        } elseif ($method === 'POST' && (($_GET['action'] ?? '') === 'send_response')) {
            $controller->sendFeedbackResponse();
        } elseif ($method === 'POST' && (($_GET['action'] ?? '') === 'export_download_history')) {
            // Ekspor riwayat unduhan ditangani DashboardController.
            $controller->exportDownloadHistory();
        } else {
            echo $controller->feedbacks();
        }
        break;
    case 'deadlines':
        checkAdmin();
        $controller = new DeadlineController($pdo);
        $action = isset($_GET['action']) ? $_GET['action'] : 'index';
        if ($method === 'POST') {
            if ($action === 'store') $controller->store();
            elseif ($action === 'update') $controller->update();
            elseif ($action === 'delete') $controller->destroy();
            else echo $controller->index();
        } else {
            echo $controller->index();
        }
        break;
    case 'catalog_export':
        $controller = new DashboardController($pdo);
        $type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'csv';
        if ($type === 'pdf') {
            $controller->exportCatalogPdf();
        } elseif ($type === 'doc') {
            $controller->exportCatalogDoc();
        } else {
            $controller->exportCatalogCsv();
        }
        break;
    case 'dataset_export':
        $controller = new DashboardController($pdo);
        $type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'pdf';
        if ($type === 'pdf') {
            $controller->exportDatasetPdf();
        } else {
            http_response_code(400);
            echo 'Bad Request';
        }
        break;
    case 'dataset_meta_export':
        $controller = new DashboardController($pdo);
        $type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'pdf';
        if ($type === 'pdf') {
            $controller->exportDatasetMetaPdf();
        } else {
            http_response_code(400);
            echo 'Bad Request';
        }
        break;
    case 'catalog_preview':
        $datasetId = (int)($_GET['dataset_id'] ?? 0);
        $file = trim((string)($_GET['file'] ?? ''));

        // Cek status verifikasi khusus untuk pengunjung publik (tanpa login)
        if (!isset($_SESSION['user']) && $datasetId > 0) {
            $stPub = $pdo->prepare('SELECT status FROM datasets WHERE id = ? LIMIT 1');
            $stPub->execute([$datasetId]);
            $dsStatus = strtolower(trim((string)$stPub->fetchColumn()));

            if ($dsStatus !== '' && !in_array($dsStatus, ['approved', 'published'], true)) {
                $isRevision = ($dsStatus === 'waiting_for_revision');
                $isArchived = ($dsStatus === 'archived');
                $titleMsg = $isArchived
                    ? 'Data Telah Diarsipkan'
                    : ($isRevision ? 'Data Sedang Dalam Revisi' : 'Data Belum Diverifikasi');
                $descMsg = $isArchived
                    ? 'Versi data ini sudah diarsipkan dan tidak ditampilkan pada pratinjau publik.'
                    : ($isRevision
                        ? 'Dataset ini sedang diperbaiki oleh produsen data dan belum dapat dipratinjau publik.'
                        : 'Dataset ini masih menunggu persetujuan verifikator. Pratinjau akan tersedia setelah data diverifikasi.');

                header('Content-Type: text/html; charset=utf-8');
                header('X-Content-Type-Options: nosniff');
                header('X-Frame-Options: SAMEORIGIN');
                header('Cache-Control: private, no-store, max-age=0');
                echo '<div style="display:flex;align-items:center;justify-content:center;min-height:240px;padding:32px 20px;font-family:Arial,sans-serif;text-align:center;color:#1e293b;">'
                    . '<div style="max-width:440px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:28px 24px;">'
                    . '<div style="width:48px;height:48px;margin:0 auto 14px;border-radius:50%;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;">!</div>'
                    . '<div style="font-size:17px;font-weight:700;margin-bottom:8px;color:#0f172a;">' . htmlspecialchars($titleMsg, ENT_QUOTES, 'UTF-8') . '</div>'
                    . '<div style="font-size:14px;line-height:1.55;color:#64748b;">' . htmlspecialchars($descMsg, ENT_QUOTES, 'UTF-8') . '</div>'
                    . '</div></div>';
                exit;
            }
        }

        if (!isCatalogDatasetFile($pdo, $datasetId, $file)) {
            http_response_code(404);
            echo 'File tidak terdaftar pada dataset ini.';
            exit;
        }

        $filePath = resolveSecureDownloadPath($file);
        if ($filePath === null || !is_file($filePath)) {
            http_response_code(404);
            echo 'File tidak ditemukan.';
            exit;
        }

        // Preview katalog boleh untuk pengunjung publik. User login tetap mengikuti hak akses divisi.
        if (!authorizeSecureDownload($pdo, $filePath, true)) {
            http_response_code(403);
            echo 'Anda tidak memiliki akses untuk melihat file ini.';
            exit;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $fname = basename($filePath);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: private, no-store, max-age=0');

        if ($ext === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . rawurlencode($fname) . '"');
            // Toolbar PDF bawaan disembunyikan oleh fragment #toolbar=0 pada iframe.
            readfile($filePath);
            exit;
        }

        if ($ext === 'csv') {
            header('Content-Type: text/html; charset=utf-8');
            $fh = fopen($filePath, 'r');
            if ($fh === false) {
                http_response_code(500);
                echo 'Gagal membaca file CSV.';
                exit;
            }

            // Deteksi otomatis pemisah (; atau ,) dan hapus BOM UTF-8 jika ada
            $firstLine = fgets($fh);
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', (string)$firstLine);
            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            rewind($fh);

            $rows = [];
            $maxRows = 2000;
            while (($row = fgetcsv($fh, 0, $delimiter)) !== false && count($rows) < $maxRows) {
                if (count($row) === 1 && trim((string)$row[0]) === '') continue;
                $rows[] = $row;
            }
            fclose($fh);

            if ($rows) {
                $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)($rows[0][0] ?? ''));
            }
            $headerRow = $rows ? array_shift($rows) : [];
            $colCount = count($headerRow);
            foreach ($rows as $r) {
                if (count($r) > $colCount) $colCount = count($r);
            }

            echo '<div class="csv-preview-scroll">';
            echo '<table class="csv-preview-table"><thead><tr><th class="csv-no">No</th>';
            for ($c = 0; $c < $colCount; $c++) {
                $label = trim((string)($headerRow[$c] ?? ''));
                echo '<th>' . htmlspecialchars($label !== '' ? $label : 'Kolom ' . ($c + 1), ENT_QUOTES, 'UTF-8') . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rows as $idx => $row) {
                echo '<tr><td class="csv-no">' . ($idx + 1) . '</td>';
                for ($c = 0; $c < $colCount; $c++) {
                    $val = trim((string)($row[$c] ?? ''));
                    echo '<td>' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></div>';
            if (count($rows) >= $maxRows - 1) {
                echo '<div class="small text-muted p-2">Pratinjau dibatasi sampai 2.000 baris pertama.</div>';
            }
            exit;
        }

        if (in_array($ext, ['docx'], true)) {
            $vendor = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendor)) require_once $vendor;
            if (!class_exists(\PhpOffice\PhpWord\IOFactory::class)) {
                http_response_code(500);
                echo 'Library PhpWord belum tersedia. Jalankan composer install.';
                exit;
            }
            try {
                $word = \PhpOffice\PhpWord\IOFactory::load($filePath);
                $writer = \PhpOffice\PhpWord\IOFactory::createWriter($word, 'HTML');
                ob_start();
                $writer->save('php://output');
                $body = ob_get_clean();
                header('Content-Type: text/html; charset=utf-8');
                echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
                echo '<title>' . htmlspecialchars($fname, ENT_QUOTES, 'UTF-8') . '</title>';
                echo '<style>body{font:14px Arial,sans-serif;margin:0;padding:24px;color:#243447;line-height:1.55}img{max-width:100%;height:auto}table{border-collapse:collapse;max-width:100%}td,th{border:1px solid #cbd5e1;padding:6px}</style>';
                echo '</head><body><h3>' . htmlspecialchars($fname, ENT_QUOTES, 'UTF-8') . '</h3>' . $body . '</body></html>';
                exit;
            } catch (Throwable $e) {
                http_response_code(422);
                echo 'Dokumen DOCX tidak dapat dipratinjau. Silakan hubungi administrator.';
                exit;
            }
        }

        if ($ext === 'doc') {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="id"><meta charset="utf-8"><body style="font:14px Arial;padding:24px">';
            echo '<h3>Pratinjau DOC belum didukung</h3><p>File .DOC merupakan format Word lama. Agar bisa dibaca langsung di website, administrator perlu mengonversinya menjadi .DOCX atau PDF.</p>';
            echo '</body></html>';
            exit;
        }

        http_response_code(415);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Jenis file ini belum didukung untuk pratinjau.';
        exit;

    case 'preview':
        $file = isset($_GET['file']) ? trim($_GET['file']) : '';
        $filePath = resolveSecureDownloadPath($file);
        if ($filePath === null) {
            http_response_code(404);
            echo 'File tidak ditemukan';
            break;
        }
        // Preview boleh diakses tanpa login (lihat authorizeSecureDownload()) -
        // khusus untuk katalog dataset publik. Aksi unduh (route 'download') di
        // bawah tetap wajib checkLogin().
        if (!authorizeSecureDownload($pdo, $filePath, true)) {
            http_response_code(403);
            echo 'Anda tidak memiliki akses untuk melihat data ini';
            break;
        }
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $fname = basename($filePath);
        if ($ext === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline');
            readfile($filePath);
            exit;
        } elseif ($ext === 'csv') {
            $fh = fopen($filePath, 'r');
            if ($fh === false) { echo 'Gagal membaca file'; exit; }
            $rows = [];
            while (($row = fgetcsv($fh)) !== false) { $rows[] = $row; }
            fclose($fh);
            $header = $rows ? array_shift($rows) : [];
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($fname) . '</title>';
            echo '<style>body{font-family:Arial,sans-serif;padding:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px 10px;text-align:left;font-size:13px}th{background:#f1f5f9;position:sticky;top:0}</style>';
            echo '</head><body><h3>' . htmlspecialchars($fname) . '</h3><table><thead><tr>';
            foreach ($header as $h) { echo '<th>' . htmlspecialchars($h) . '</th>'; }
            echo '</tr></thead><tbody>';
            foreach ($rows as $row) {
                echo '<tr>';
                foreach ($row as $cell) { echo '<td>' . htmlspecialchars($cell) . '</td>'; }
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
            exit;
        } elseif (in_array($ext, ['xls', 'xlsx'])) {
            $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($fname) . '</title>';
            $html .= '<style>body{font-family:Arial,sans-serif;padding:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px 10px;text-align:left;font-size:13px}th{background:#f1f5f9;position:sticky;top:0}</style>';
            $html .= '</head><body><h3>' . htmlspecialchars($fname) . '</h3>';
            $vendor = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendor)) {
                require_once $vendor;
                if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                    try {
                        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
                        foreach ($spreadsheet->getAllSheets() as $sheet) {
                            $html .= '<h4>' . htmlspecialchars($sheet->getTitle()) . '</h4><table><thead><tr>';
                            $highestRow = $sheet->getHighestRow();
                            $highestCol = $sheet->getHighestColumn();
                            $colRange = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);
                            $firstRow = true;
                            for ($row = 1; $row <= $highestRow; $row++) {
                                echo '';
                                if ($firstRow) { $html .= '</tr></thead><tbody>'; $firstRow = false; }
                                $html .= '<tr>';
                                for ($col = 1; $col <= $colRange; $col++) {
                                    $cell = $sheet->getCellByColumnAndRow($col, $row);
                                    $val = $cell->getValue();
                                    $html .= '<td>' . htmlspecialchars((string)$val) . '</td>';
                                }
                                $html .= '</tr>';
                            }
                            $html .= '</tbody></table>';
                        }
                    } catch (\Throwable $e) {
                        $html .= '<p class="text-danger">Gagal membaca Excel: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    }
                } else {
                    $html .= '<p class="text-danger">PhpSpreadsheet belum terpasang.</p>';
                }
            } else {
                $html .= '<p class="text-danger">Library belum terpasang.</p>';
            }
            $html .= '</body></html>';
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            exit;
        } elseif (in_array($ext, ['doc', 'docx'])) {
            $vendor = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendor)) { require_once $vendor; }
            if ($ext === 'docx' && class_exists(\PhpOffice\PhpWord\IOFactory::class) && class_exists(\Dompdf\Dompdf::class)) {
                try {
                    $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
                    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
                    ob_start();
                    $writer->save('php://output');
                    $htmlContent = ob_get_clean();
                    $htmlContent = '<h3 style="font-family:Arial;margin:0 0 12px 0">' . htmlspecialchars($fname) . '</h3>' . $htmlContent;
                    $dompdf = new \Dompdf\Dompdf();
                    $dompdf->loadHtml($htmlContent, 'UTF-8');
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: inline');
                    echo $dompdf->output();
                    exit;
                } catch (\Throwable $e) {
                    header('Content-Type: application/msword');
                    header('Content-Disposition: inline');
                    header('Content-Length: ' . filesize($filePath));
                    readfile($filePath);
                    exit;
                }
            } else {
                header('Content-Type: application/msword');
                header('Content-Disposition: inline');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
                exit;
            }
        } else {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: inline');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        }
        break;
    case 'download':
        checkLogin();
        $file = isset($_GET['file']) ? trim($_GET['file']) : '';
        $filePath = resolveSecureDownloadPath($file);
        if ($filePath === null) {
            http_response_code(404);
            echo 'File tidak ditemukan';
            break;
        }
        if (!authorizeSecureDownload($pdo, $filePath)) {
            http_response_code(403);
            echo 'Anda tidak memiliki akses untuk mengunduh data ini';
            break;
        }
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'csv'  => 'text/csv',
            'pdf'  => 'application/pdf',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'zip'  => 'application/zip',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';

        // Catat log unduhan user internal/login
        try {
            $logStmt = $pdo->prepare('INSERT INTO download_logs (file_name, user_id, downloaded_at) VALUES (?, ?, NOW())');
            $logStmt->execute([
                basename($filePath),
                isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null
            ]);
        } catch (\Throwable $e) {}

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache');
        readfile($filePath);
        exit;
    case 'download_word_pdf':
        checkLogin();
        $file = isset($_GET['file']) ? trim($_GET['file']) : '';
        $filePath = resolveSecureDownloadPath($file);
        if ($filePath === null) {
            http_response_code(404);
            echo 'File tidak ditemukan';
            break;
        }
        if (!authorizeSecureDownload($pdo, $filePath)) {
            http_response_code(403);
            echo 'Anda tidak memiliki akses untuk mengunduh data ini';
            break;
        }

        // Catat log unduhan Word-to-PDF
        try {
            $logStmt = $pdo->prepare('INSERT INTO download_logs (file_name, user_id, downloaded_at) VALUES (?, ?, NOW())');
            $logStmt->execute([
                basename($filePath),
                isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null
            ]);
        } catch (\Throwable $e) {}
        
        $vendor = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendor)) { require_once $vendor; }
        $extDl = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($extDl === 'docx' && class_exists(\PhpOffice\PhpWord\IOFactory::class) && class_exists(\Dompdf\Dompdf::class)) {
            try {
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
                $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
                ob_start();
                $writer->save('php://output');
                $htmlContent = ob_get_clean();
                $fname = pathinfo($filePath, PATHINFO_FILENAME);
                $htmlContent = '<h3 style="font-family:Arial;margin:0 0 12px 0">' . htmlspecialchars($fname) . '</h3>' . $htmlContent;
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($htmlContent, 'UTF-8');
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fname . '.pdf"');
                echo $dompdf->output();
                exit;
            } catch (\Throwable $e) {
                header('Content-Type: application/msword');
                header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
                exit;
            }
        } else {
            header('Content-Type: application/msword');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        }
        break;
    case 'stats':
        $controller = new DashboardController($pdo);
        echo $controller->stats();
        break;
    case 'about':
        $controller = new DashboardController($pdo);
        echo $controller->about();
        break;
    case 'contact':
        $controller = new DashboardController($pdo);
        if ($method === 'POST') {
            $controller->contactSubmit();
        } else {
            echo $controller->contact();
        }
        break;
    case 'dataset':
        $action = isset($_GET['action']) ? $_GET['action'] : 'index';
        // Produsen memakai alur Input Dataset baru (route=input); alur lama hanya untuk admin.
        if (isset($_SESSION['user']) && in_array(strtolower(trim($_SESSION['user']['role'])), ['produsen', 'produsen_data'], true)
            && in_array($action, ['index', 'create', 'edit', 'years', 'store', 'update'], true)) {
            header('Location: index.php?route=input');
            exit;
        }
        if ($action !== 'show' && $action !== 'feedback' && $action !== 'submit_revision') {
            checkRoles(['super_admin', 'produsen_data']);
        }
        if ($method === 'POST' && $action === 'feedback') {
            if (!isset($_SESSION['user']) || !in_array(strtolower(trim($_SESSION['user']['role'])), ['pimpinan', 'super_admin'])) {
                header('Location: index.php?route=login');
                exit;
            }
        }
        $controller = new DatasetController($pdo);
        if ($method === 'POST') {
            if ($action === 'store') $controller->store();
            elseif ($action === 'update') $controller->update();
            elseif ($action === 'delete') $controller->destroy();
            elseif ($action === 'delete_theme') $controller->destroyTheme();
            elseif ($action === 'update_theme_desc') $controller->updateThemeDescription();
            elseif ($action === 'delete_file') $controller->deleteFile();
            elseif ($action === 'delete_doc') $controller->deleteDoc();
            elseif ($action === 'delete_pdf') $controller->deletePdf();
            elseif ($action === 'feedback') $controller->submitFeedback();
            elseif ($action === 'submit_revision') $controller->submitRevision();
            else echo $controller->index();
        } else {
            if ($action === 'create') echo $controller->create();
            elseif ($action === 'edit') echo $controller->edit();
            elseif ($action === 'show') echo $controller->show();
            elseif ($action === 'years') echo $controller->years();
            else echo $controller->index();
        }
        break;
    case 'input':
            checkProdusen();
            $action = $_GET['action'] ?? '';
            $controller = new ProducerController($pdo);
            if ($method === 'POST' && $action === 'save_report') $controller->saveReport();
            elseif ($method === 'POST' && $action === 'delete_year') $controller->deleteYear();
            elseif ($action === 'years') echo $controller->years();
            elseif ($action === 'report') echo $controller->report();
            elseif ($action === 'mine') echo $controller->mine();
            else echo $controller->input();
            break;
    case 'plan':
        $action = $_GET['action'] ?? 'form';
        $controller = new PlanController($pdo);
        if (in_array($action, ['form', 'save'], true)) checkRoles(['super_admin', 'produsen_data']);
        elseif (in_array($action, ['list', 'approve', 'revise', 'update_status'], true)) checkRoles(['verifikator']);
        elseif (in_array($action, ['editor', 'save_template', 'save_csv'], true)) checkAdmin();
        else checkLogin();
        if ($method === 'POST') {
            if ($action === 'save') $controller->save();
            elseif ($action === 'update_status') $controller->updateStatus(); elseif ($action === 'approve') $controller->verify(true);
            elseif ($action === 'revise') $controller->verify(false);
            elseif ($action === 'save_template') $controller->saveTemplate();
            elseif ($action === 'save_csv') $controller->saveCsv();
        } else {
            if ($action === 'csv') $controller->downloadCsv();
            elseif ($action === 'show') echo $controller->show();
            elseif ($action === 'list') echo $controller->index();
            elseif ($action === 'editor') echo $controller->editor();
            else echo $controller->form();
        }
        break;
    case 'users':
        checkAdmin();
        $controller = new UserController($pdo);
        if ($method === 'POST') {
            $action = isset($_GET['action']) ? $_GET['action'] : 'index';
            if ($action === 'store') $controller->store();
            elseif ($action === 'update') $controller->update();
            elseif ($action === 'delete') $controller->destroy();
            elseif ($action === 'reset') $controller->resetPassword();
            else echo $controller->index();
        } else {
            $action = isset($_GET['action']) ? $_GET['action'] : 'index';
            if ($action === 'create') echo $controller->create();
            elseif ($action === 'edit') echo $controller->edit();
            else echo $controller->index();
        }
        break;
    case 'guidebook':
        checkAdmin();
        $controller = new GuideBookController($pdo);
        if ($method === 'POST') {
            $controller->upload();
        } else {
            echo $controller->form();
        }
        break;
    case 'policy-brief':
    $controller = new PolicyBriefController($pdo);
    $action = $_GET['action'] ?? 'index';

    if ($action === 'request_download' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/controllers/PublicationDownloadController.php';
        $downloadController = new PublicationDownloadController($pdo);
        $downloadController->handle();
    } elseif ($action === 'download') {
        $controller->download();
    } else {
        echo $controller->index();
    }
    break;
    case 'policy-brief-admin':
    require_once __DIR__ . '/controllers/PolicyBriefController.php';
    $ctrl = new PolicyBriefController($pdo);
    $action = $_GET['action'] ?? 'manage';
    if ($action === 'form') {
        echo $ctrl->form();
    } elseif ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $ctrl->save();
    } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $ctrl->delete();
    } else {
        echo $ctrl->manage();
    }
    break;
    case 'tanda-tangan':
        checkAdmin();
        $controller = new SignatureController($pdo);
        if ($method === 'POST') {
            $controller->save();
        } else {
            echo $controller->form();
        }
        break;
    case 'logs':
        checkAdmin();
        $controller = new LogController($pdo);
        echo $controller->index();
        break;
    case 'pesan-masuk':
        checkAdmin();
        $controller = new LogController($pdo);
        echo $controller->inbox();
        break;
    case 'approvals':
        checkRoles(['verifikator']);
        $controller = new DatasetController($pdo);
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if ($method === 'POST') {
            // Tombol Setujui/Revisi di daftar sudah diganti ubah status di halaman detail (update_status).
            if ($action === 'update_status') $controller->updateStatus();
            else echo $controller->approvals();
        } else {
            if ($action === 'show') echo $controller->approvalDetail();
            else echo $controller->approvals();
        }
        break;
    case 'revisions':
        checkRoles(['produsen_data', 'produsen']);
        $controller = new DashboardController($pdo);
        echo $controller->producerRevisions();
        break;
    case 'metadata':
        checkRoles(['super_admin', 'produsen_data']);
        $action = isset($_GET['action']) ? $_GET['action'] : 'templates';
        if ($action === 'import') {
            $controller = new MetadataController($pdo);
            if ($method === 'POST') {
                echo $controller->importProcess();
            } else {
                echo $controller->importForm();
            }
        } else {
            $controller = new DatasetController($pdo);
            echo $controller->metadataTemplates();
        }
        break;
    case 'integration':
        checkRoles(['super_admin', 'produsen_data']);
        $controller = new IntegrationController($pdo);
        echo $controller->index();
        break;
    case 'dashboard_metrics':
        checkRoles(['super_admin']);
        $controller = new DashboardController($pdo);
        if ($method === 'POST') {
            $controller->saveMetricSettings();
        } else {
            echo $controller->metricSettings();
        }
        break;
    case 'verifikator':
        checkVerifikator();
        $controller = new DashboardController($pdo);
        echo $controller->adminDashboard();
        break;
    case 'si-cakab':
        checkLogin();
        $controller = new SiCakabController($pdo);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'submit' || $action === 'update') {
                echo $controller->store();
            } elseif ($action === 'submit_tl') {
                echo $controller->submitTindakLanjut();
            } elseif ($action === 'submit_tl_hasil') {
                echo $controller->submitHasilTindakLanjut();
            } elseif ($action === 'delete') {
                echo $controller->delete();
            } else {
                echo $controller->dashboard();
            }
        } else {
            $action = $_GET['action'] ?? '';
            if ($action === 'create' || $action === 'edit') {
                echo $controller->form();
            } elseif ($action === 'detail') {
                echo $controller->detail();
            } elseif ($action === 'export_pdf') {
                $controller->exportPdf();
            } elseif ($action === 'export_all_pdf') {
                $controller->exportYearlyPdf();
            } else {
                echo $controller->dashboard();
            }
        }
        break;
    case 'si-cakab-target':
        checkLogin();
        $controller = new SiCakabController($pdo);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'store') {
                echo $controller->storeTarget();
            } elseif ($action === 'update') {
                echo $controller->updateTarget();
            } elseif ($action === 'delete') {
                echo $controller->deleteTarget();
            } else {
                echo $controller->setTargetForm();
            }
        } else {
            echo $controller->setTargetForm();
        }
        break;
    case 'si-cakab-evaluasi':
        checkLogin();
        $controller = new SiCakabController($pdo);
        echo $controller->adminList();
        break;
    case 'si-cakab-evaluasi-detail':
        checkLogin();
        $controller = new SiCakabController($pdo);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_GET['action'] ?? '') === 'submit_evaluasi')) {
            echo $controller->adminSubmitEvaluasi();
        } else {
            echo $controller->adminDetail();
        }
        break;
    case 'si-cakab-dropdown':
        checkSicakabManage();
        $controller = new SicakabDropdownController($pdo);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'store') {
                echo $controller->store();
            } elseif ($action === 'update') {
                echo $controller->update();
            } elseif ($action === 'delete') {
                echo $controller->delete();
            } else {
                echo $controller->manage();
            }
        } else {
            echo $controller->manage();
        }
        break;
    case 'si-cakab-satuan':
        checkSicakabManage();
        $controller = new SicakabDropdownController($pdo);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'store') {
                echo $controller->storeSatuan();
            } elseif ($action === 'update') {
                echo $controller->updateSatuan();
            } elseif ($action === 'toggle') {
                echo $controller->toggleSatuan();
            } elseif ($action === 'delete') {
                echo $controller->deleteSatuan();
            } else {
                echo $controller->manageSatuan();
            }
        } else {
            echo $controller->manageSatuan();
        }
        break;
    default:
        if (strpos($route, 'api/') === 0) {
            $controller = new ApiController($pdo);
            header('Content-Type: application/json');
            if ($route === 'api/datasets') {
                echo json_encode($controller->datasets());
            } elseif ($route === 'api/inovasi') {
                echo json_encode($controller->inovasi());
            } elseif ($route === 'api/peneliti') {
                echo json_encode($controller->peneliti());
            } elseif ($route === 'api/peneliti_gender') {
                echo json_encode($controller->penelitiGender());
            } elseif ($route === 'api/metric_series') {
                echo json_encode($controller->metricSeries($_GET['type'] ?? ''));
            } elseif ($route === 'api/metric_by_bidang') {
                echo json_encode($controller->metricByBidang($_GET['type'] ?? ''));
            } elseif ($route === 'api/datasets_by_bidang') {
                echo json_encode($controller->datasetsByBidang());
            } elseif ($route === 'api/catalog_detail') {
                $id = intval($_GET['id'] ?? 0);
                echo json_encode($id > 0 ? $controller->catalogDetail($id) : null);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Not Found']);
            }
        } else {
            http_response_code(404);
            echo 'Not Found';
        }
        break;
}