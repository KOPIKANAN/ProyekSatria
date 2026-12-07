<?php
class DeadlineController extends BaseController
{
    
    
    
    private function buildValidDeadlineAt($date, $time, $defaultTime = '23:59')
    {
        $date = trim((string)$date);
        $time = trim((string)$time);
        if ($time === '') $time = $defaultTime;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return null;
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        if (!checkdate($m, $d, $y)) return null;
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time)) return null;
        return $date . ' ' . $time . ':00';
    }
    
    
    private function parseStartAt($prefix = '')
    {
        $dateRaw = trim($_POST[$prefix . 'start_date'] ?? '');
        if ($dateRaw === '') {
            return [null, null];
        }
        $startAt = $this->buildValidDeadlineAt($dateRaw, $_POST[$prefix . 'start_time'] ?? '', '00:00');
        if ($startAt === null) {
            return [null, 'Tanggal/jam mulai tidak valid'];
        }
        return [$startAt, null];
    }
    public function index()
    {
        checkAdmin();
        $deadlineModel = new Deadline($this->pdo);
        return $this->render('admin/deadlines', [
            'deadlines' => $deadlineModel->all(),
        ]);
    }
    public function store()
    {
        checkAdmin();
        $namaEvent = trim($_POST['nama_event'] ?? '');
        [$startAt, $startErr] = $this->parseStartAt();
        $deadlineAt = $this->buildValidDeadlineAt($_POST['deadline_date'] ?? '', $_POST['deadline_time'] ?? '', '23:59');
        if ($namaEvent === '') {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode('Nama event/kegiatan wajib diisi'));
            exit;
        }
        if ($startErr !== null) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode($startErr));
            exit;
        }
        if ($deadlineAt === null) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode('Tanggal/jam akhir tenggat tidak valid'));
            exit;
        }
        if ($startAt !== null && $startAt > $deadlineAt) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode('Tanggal mulai harus sebelum atau sama dengan tanggal akhir tenggat'));
            exit;
        }
        $model = new Deadline($this->pdo);
        $model->create($namaEvent, null, $startAt, $deadlineAt, $_SESSION['user']['id'] ?? null);
        header('Location: index.php?route=deadlines&ok=1&ok_msg=' . rawurlencode('Tenggat waktu berhasil disimpan'));
        exit;
    }
    public function update()
    {
        checkAdmin();
        $id = intval($_POST['id'] ?? 0);
        $namaEvent = trim($_POST['nama_event'] ?? '');
        [$startAt, $startErr] = $this->parseStartAt();
        $deadlineAt = $this->buildValidDeadlineAt($_POST['deadline_date'] ?? '', $_POST['deadline_time'] ?? '', '23:59');
        if ($id <= 0 || $namaEvent === '' || $deadlineAt === null) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode('Data tenggat tidak valid, nama event wajib diisi'));
            exit;
        }
        if ($startErr !== null) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode($startErr));
            exit;
        }
        if ($startAt !== null && $startAt > $deadlineAt) {
            header('Location: index.php?route=deadlines&error_msg=' . rawurlencode('Tanggal mulai harus sebelum atau sama dengan tanggal akhir tenggat'));
            exit;
        }
        $model = new Deadline($this->pdo);
        $model->update($id, $namaEvent, null, $startAt, $deadlineAt);
        header('Location: index.php?route=deadlines&ok=1&ok_msg=' . rawurlencode('Tenggat waktu berhasil diperbarui'));
        exit;
    }
    public function destroy()
    {
        checkAdmin();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $model = new Deadline($this->pdo);
            $model->delete($id);
        }
        header('Location: index.php?route=deadlines&ok=1&ok_msg=' . rawurlencode('Tenggat waktu berhasil dihapus'));
        exit;
    }
}
