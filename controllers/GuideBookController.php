<?php
class GuideBookController extends BaseController
{
    public function form()
    {
        checkAdmin();
        $model = new Setting($this->pdo);
        $file = $model->get('guidebook_file', 'assets/pdf/Guidebook SATRIA BRIDA.pdf');
        $originalName = $model->get('guidebook_original_name', basename($file));
        $fullPath = __DIR__ . '/../' . $file;
        $fileSize = is_file($fullPath) ? filesize($fullPath) : null;
        return $this->render('admin/guidebook', [
            'file' => $file,
            'originalName' => $originalName,
            'fileSize' => $fileSize,
        ]);
    }

    public function upload()
    {
        checkAdmin();
        $redirect = 'index.php?route=guidebook';

        if (!isset($_FILES['guidebook']) || $_FILES['guidebook']['error'] === UPLOAD_ERR_NO_FILE) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Pilih file PDF terlebih dahulu'));
            exit;
        }
        if ($_FILES['guidebook']['error'] !== UPLOAD_ERR_OK) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Upload gagal, silakan coba lagi'));
            exit;
        }
        if ($_FILES['guidebook']['size'] > MAX_UPLOAD_SIZE) {
            $mb = intval(MAX_UPLOAD_SIZE / (1024 * 1024));
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Ukuran file melebihi batas ' . $mb . 'MB'));
            exit;
        }

        $ext = strtolower(pathinfo($_FILES['guidebook']['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['guidebook']['tmp_name']);
        finfo_close($finfo);
        if ($ext !== 'pdf' || $mime !== 'application/pdf') {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('File harus berformat PDF'));
            exit;
        }

        $originalName = basename($_FILES['guidebook']['name']);
        $filename = 'guidebook_' . time() . '.pdf';
        $target = UPLOAD_GUIDEBOOK_PATH . '/' . $filename;
        if (!move_uploaded_file($_FILES['guidebook']['tmp_name'], $target)) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Gagal menyimpan file'));
            exit;
        }

        $model = new Setting($this->pdo);
        $oldFile = $model->get('guidebook_file');
        $model->set('guidebook_file', 'uploads/guidebook/' . $filename);
        $model->set('guidebook_original_name', $originalName);

        // Hapus file lama kalau itu hasil upload sebelumnya (bukan file bawaan di assets/pdf),
        // supaya folder uploads/guidebook tidak menumpuk file yang sudah tidak dipakai.
        if ($oldFile && strpos($oldFile, 'uploads/guidebook/') === 0) {
            $oldPath = __DIR__ . '/../' . $oldFile;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'guidebook_update', $originalName);
        }

        header('Location: ' . $redirect . '&ok=1&ok_msg=' . rawurlencode('Guide Book berhasil diperbarui'));
        exit;
    }
}
