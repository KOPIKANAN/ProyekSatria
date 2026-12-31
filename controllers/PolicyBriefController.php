<?php
class PolicyBriefController extends BaseController
{
    // Halaman Tampilan Publik & Peran Lain (3 Kolom sesuai wireframe)
    public function index()
    {
        $stmt = $this->pdo->query("SELECT * FROM policy_briefs ORDER BY year DESC, id DESC");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $selectedItem = null;

        if (!empty($items)) {
            foreach ($items as $item) {
                if ((int)$item['id'] === $selectedId) {
                    $selectedItem = $item;
                    break;
                }
            }
            if (!$selectedItem) {
                $selectedItem = $items[0];
            }
        }

        $isLogged = isset($_SESSION['user']);
        if ($isLogged) {
            $role = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
            if (in_array($role, ['produsen', 'produsen_data', 'verifikator', 'pimpinan', 'super_admin'], true)) {
                extract([
                    'items' => $items,
                    'selected' => $selectedItem,
                    'isAdminLayout' => true,
                ]);
                ob_start();
                require __DIR__ . '/../views/layouts/admin_header.php';
                require __DIR__ . '/../views/policy_brief/index.php';
                require __DIR__ . '/../views/layouts/admin_footer.php';
                return ob_get_clean();
            }
        }

        // Render dengan header & footer publik (user belum login)
        extract([
            'items' => $items,
            'selected' => $selectedItem,
            'isAdminLayout' => false,
        ]);
        ob_start();
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/policy_brief/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
        return ob_get_clean();
    }

    // Unduh langsung file PDF Policy Brief + catat ke download_logs
    public function download()
    {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $this->pdo->prepare("SELECT * FROM policy_briefs WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item || empty($item['pdf_path'])) {
            http_response_code(404);
            echo 'Dokumen Policy Brief tidak ditemukan.';
            exit;
        }

        $filePath = realpath(__DIR__ . '/../' . $item['pdf_path']);
        $allowedRoot = realpath(UPLOAD_POLICY_BRIEF_PATH);

        if (!$filePath || !is_file($filePath) || !$allowedRoot || strpos($filePath, $allowedRoot) !== 0) {
            http_response_code(404);
            echo 'File fisik tidak ditemukan di server.';
            exit;
        }

        // Catat ke download_logs agar terhitung di "Download Hari Ini" pada footer
        try {
            $logStmt = $this->pdo->prepare("INSERT INTO download_logs (file_name, user_id, downloaded_at) VALUES (?, ?, NOW())");
            $logStmt->execute([
                basename($filePath),
                isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null
            ]);
        } catch (\Throwable $e) {}

        $downloadName = !empty($item['original_pdf_name']) ? $item['original_pdf_name'] : basename($filePath);
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache');
        readfile($filePath);
        exit;
    }

    // Halaman Utama Admin: Daftar Policy Brief + Preview Dokumen di kanan
    public function manage()
    {
        checkAdmin();
        $stmt = $this->pdo->query("SELECT * FROM policy_briefs ORDER BY id DESC");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->render('admin/policy_brief', [
            'items' => $items,
        ]);
    }

    // Halaman Form Tambah / Edit Policy Brief + Live Preview di kanan
    public function form()
    {
        checkAdmin();
        $editItem = null;
        if (!empty($_GET['edit_id'])) {
            $eStmt = $this->pdo->prepare("SELECT * FROM policy_briefs WHERE id = ? LIMIT 1");
            $eStmt->execute([(int)$_GET['edit_id']]);
            $editItem = $eStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        return $this->render('admin/policy_brief_form', [
            'editItem' => $editItem,
        ]);
    }

    // Simpan / Update Policy Brief (Khusus Super Admin)
    public function save()
    {
        checkAdmin();
        $redirect = 'index.php?route=policy-brief-admin';

        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $summary = trim((string)($_POST['summary'] ?? ''));
        $recommendation = trim((string)($_POST['recommendation'] ?? ''));
        $author = trim((string)($_POST['author'] ?? ''));
        $bidang = trim((string)($_POST['bidang'] ?? ''));
        $year = trim((string)($_POST['year'] ?? ''));
        $keywords = trim((string)($_POST['keywords'] ?? ''));

        if ($title === '' || $summary === '') {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Judul dan Summary wajib diisi'));
            exit;
        }

        $existing = null;
        if ($id > 0) {
            $stmt = $this->pdo->prepare("SELECT * FROM policy_briefs WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Data tidak ditemukan'));
                exit;
            }
        }

        $pdfPath = $existing['pdf_path'] ?? '';
        $originalPdfName = $existing['original_pdf_name'] ?? '';
        $coverPath = $existing['cover_path'] ?? null;

        // 1. Proses Upload PDF Policy Brief
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Gagal mengunggah file PDF'));
                exit;
            }
            $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Dokumen Policy Brief harus berformat PDF'));
                exit;
            }
            $newPdfName = 'pb_doc_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
            $targetPdf = UPLOAD_POLICY_BRIEF_PATH . '/' . $newPdfName;
            if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $targetPdf)) {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Gagal menyimpan file PDF ke server'));
                exit;
            }
            if ($pdfPath && is_file(__DIR__ . '/../' . $pdfPath)) {
                @unlink(__DIR__ . '/../' . $pdfPath);
            }
            $pdfPath = 'uploads/policy_brief/' . $newPdfName;
            $originalPdfName = basename($_FILES['pdf_file']['name']);
        } elseif ($id === 0) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('File PDF Policy Brief wajib diunggah'));
            exit;
        }

        // 2. Proses Upload Gambar Sampul (Opsional, JPG/PNG/WEBP)
        if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
                $imgExt = strtolower(pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION));
                if (!in_array($imgExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Gambar sampul harus berformat JPG, PNG, atau WEBP'));
                    exit;
                }
                $newCoverName = 'pb_cover_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $imgExt;
                $targetCover = UPLOAD_POLICY_BRIEF_PATH . '/' . $newCoverName;
                if (move_uploaded_file($_FILES['cover_file']['tmp_name'], $targetCover)) {
                    if ($coverPath && is_file(__DIR__ . '/../' . $coverPath)) {
                        @unlink(__DIR__ . '/../' . $coverPath);
                    }
                    $coverPath = 'uploads/policy_brief/' . $newCoverName;
                }
            }
        }

        $publishedDate = trim((string)($_POST['published_date'] ?? ''));
        if ($publishedDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedDate)) {
            $yearVal = (int)substr($publishedDate, 0, 4);
        } else {
            $publishedDate = null;
            $yearVal = ($year !== '' && is_numeric($year)) ? (int)$year : null;
        }

        if ($id > 0) {
            $upd = $this->pdo->prepare(
                "UPDATE policy_briefs
                 SET title = ?, summary = ?, recommendation = ?, author = ?, bidang = ?, published_date = ?, year = ?, keywords = ?, cover_path = ?, pdf_path = ?, original_pdf_name = ?
                 WHERE id = ?"
            );
            $upd->execute([$title, $summary, $recommendation ?: null, $author ?: null, $bidang ?: null, $publishedDate, $yearVal, $keywords ?: null, $coverPath, $pdfPath, $originalPdfName, $id]);
            $msg = 'Policy Brief berhasil diperbarui';
        } else {
            $ins = $this->pdo->prepare(
                "INSERT INTO policy_briefs (title, summary, recommendation, author, bidang, published_date, year, keywords, cover_path, pdf_path, original_pdf_name, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->execute([$title, $summary, $recommendation ?: null, $author ?: null, $bidang ?: null, $publishedDate, $yearVal, $keywords ?: null, $coverPath, $pdfPath, $originalPdfName, $_SESSION['user']['id'] ?? null]);
            $msg = 'Policy Brief berhasil ditambahkan';
        }

        header('Location: ' . $redirect . '&ok=1&ok_msg=' . rawurlencode($msg));
        exit;
    }

    // Hapus Policy Brief (Khusus Super Admin)
    public function delete()
    {
        checkAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $this->pdo->prepare("SELECT cover_path, pdf_path FROM policy_briefs WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            foreach (['cover_path', 'pdf_path'] as $col) {
                $rel = trim((string)($row[$col] ?? ''));
                if ($rel === '') continue;

                $candidates = [
                    __DIR__ . '/../' . ltrim($rel, '/\\'),
                ];
                if (defined('UPLOAD_POLICY_BRIEF_PATH')) {
                    $candidates[] = rtrim(UPLOAD_POLICY_BRIEF_PATH, '/\\') . '/' . basename($rel);
                }

                foreach ($candidates as $path) {
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
            }
            $del = $this->pdo->prepare("DELETE FROM policy_briefs WHERE id = ?");
            $del->execute([$id]);
        }

        header('Location: index.php?route=policy-brief-admin&ok=1&ok_msg=' . rawurlencode('Policy Brief berhasil dihapus'));
        exit;
    }
}