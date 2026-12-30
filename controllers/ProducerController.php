<?php
// Alur produsen: Input Dataset (pilih folder -> Perencanaan / Pelaporan Data) dan Data Terkirim Saya.
class ProducerController extends BaseController
{
    private $folders;
    public function __construct($pdo)
    {
        parent::__construct($pdo);
        $this->folders = new DatasetFolder($pdo);
    }

    private function allowed($f)
    {
        $dc = new DatasetController($this->pdo);
        return $dc->canManageDataset(['title' => $f['name'], 'category' => $f['category'], 'target_divisi' => null, 'user_id' => null]);
    }

    private function myFolders()
    {
        return array_values(array_filter($this->folders->all(), [$this, 'allowed']));
    }

    private function back($url, $msg, $key = 'error_msg')
    {
        header('Location: ' . $url . '&' . $key . '=' . rawurlencode($msg));
        exit;
    }

    private function findReport($f, $tahun)
    {
        $st = $this->pdo->prepare("SELECT * FROM datasets WHERE title = ? AND category = ? AND tahun_data = ? AND COALESCE(status, '') != 'template' ORDER BY id DESC LIMIT 1");
        $st->execute([$f['name'], $f['category'], $tahun]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function input()
    {
        return $this->render('producer/input', ['folders' => $this->myFolders(), 'jenisList' => Plan::JENIS]);
    }

    public function years()
    {
        $f = $this->folders->find(intval($_GET['folder'] ?? 0));
        if (!$f || !$this->allowed($f)) $this->back('index.php?route=input', 'Folder dataset tidak ditemukan atau tidak memiliki akses');
        $st = $this->pdo->prepare("SELECT * FROM datasets WHERE title = ? AND category = ? AND COALESCE(status, '') != 'template' ORDER BY tahun_data DESC, id DESC");
        $st->execute([$f['name'], $f['category']]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $list = [];
        foreach ($rows as $d) {
            $csv = !empty($d['file_path']) ? DatasetFolder::readCsv($d['file_path']) : null;
            $list[] = [
                'id' => (int)$d['id'],
                'tahun' => (int)($d['tahun_data'] ?: $d['year']),
                'status' => $d['status'],
                'isi' => $csv ? count($csv[1]) . ' baris' : '-',
                'locked' => in_array($d['status'], ['approved', 'published', 'archived'], true),
            ];
        }
        return $this->render('producer/years', ['f' => $f, 'list' => $list]);
    }

    public function report()
    {
        $f = $this->folders->find(intval($_GET['folder'] ?? 0));
        $tahun = intval($_GET['tahun'] ?? 0);
        if (!$f || !$this->allowed($f) || $tahun < 2000) $this->back('index.php?route=input', 'Pilih folder dan tahun terlebih dahulu');
        $reqId = intval($_GET['id'] ?? 0);
        if ($reqId > 0) {
            $st = $this->pdo->prepare('SELECT * FROM datasets WHERE id = ? AND title = ? AND category = ? AND tahun_data = ? LIMIT 1');
            $st->execute([$reqId, $f['name'], $f['category'], $tahun]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        } else {
            $row = $this->findReport($f, $tahun);
        }
        $cols = $f['cols'];
        $rows = [];
        if ($row && $row['file_path'] && ($csv = DatasetFolder::readCsv($row['file_path']))) list($cols, $rows) = $csv;
        return $this->render('producer/report', ['f' => $f, 'tahun' => $tahun, 'row' => $row, 'cols' => $cols, 'rows' => $rows,
            'locked' => $row && in_array($row['status'], ['approved', 'published', 'archived'], true),
            'tpl' => (new Plan($this->pdo))->getCsv($f['jenis']) ?: ['cols' => $f['cols'], 'rows' => []],
            'rspec' => (new Plan($this->pdo))->reportSpec($f['jenis'])]);
    }

    public function saveReport()
    {
        $f = $this->folders->find(intval($_POST['folder'] ?? 0));
        $tahun = intval($_POST['tahun'] ?? 0);
        if (!$f || !$this->allowed($f) || $tahun < 2000) $this->back('index.php?route=input', 'Data tidak valid');
        $url = 'index.php?route=input&action=report&folder=' . $f['id'] . '&tahun=' . $tahun;
        $row = $this->findReport($f, $tahun);
        if ($row && in_array($row['status'], ['approved', 'published'], true)) $this->back($url, 'Data sudah terverifikasi dan terkunci');

        $cols = array_values(array_filter(array_map('trim', (array)($_POST['cols'] ?? [])), 'strlen'));
        $rows = [];
        foreach ((json_decode($_POST['rows'] ?? '[]', true) ?: []) as $r) {
            $r = array_slice(array_pad(array_map('trim', array_map('strval', (array)$r)), count($cols), ''), 0, count($cols));
            if (implode('', $r) !== '') $rows[] = $r;
        }
        $pic = trim($_POST['pic'] ?? '');
        $needPic = false;
        foreach ((new Plan($this->pdo))->reportSpec($f['jenis']) as $sec) foreach ($sec[1] as $q) if ($q[0] === 'Nama PIC') $needPic = true;
        if (!$cols || !$rows || ($needPic && $pic === '')) $this->back($url, 'Isi minimal satu baris data' . ($needPic ? ' dan nama PIC' : ''));

        $file = DatasetFolder::writeCsv($cols, $rows, $f['name'] . '-' . $tahun);
        $pdf = '';
        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'doc', 'docx'], true) || $_FILES['attachment']['size'] > MAX_UPLOAD_SIZE) $this->back($url, 'Lampiran harus PDF/DOC maks 10MB');
            $pdf = time() . '_' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $_FILES['attachment']['name']);
            move_uploaded_file($_FILES['attachment']['tmp_name'], rtrim(UPLOAD_DATASETS_PATH, '/\\') . '/' . $pdf);
        }
        // Pertahankan deskripsi katalog yang sudah ada agar tidak tertimpa produsen
        $desc = '';
        if ($row) {
            $desc = trim((string)($row['deskripsi'] ?? $row['description'] ?? ''));
        }
        if ($desc === '') {
            $stDesc = $this->pdo->prepare("SELECT description, deskripsi FROM datasets WHERE title = ? AND category = ? AND (COALESCE(deskripsi, '') <> '' OR COALESCE(description, '') <> '') ORDER BY id DESC LIMIT 1");
            $stDesc->execute([$f['name'], $f['category']]);
            if ($prevDesc = $stDesc->fetch(PDO::FETCH_ASSOC)) {
                $desc = trim((string)($prevDesc['deskripsi'] ?: $prevDesc['description']));
            }
        }
        $isPdf = $pdf && substr($pdf, -4) === '.pdf';
        $u = $_SESSION['user'];

        // Jika sudah ada data di tahun yang sama, arsipkan data lama lalu buat baris baru
        $pdfPath = $isPdf ? $pdf : ($row['pdf_path'] ?? '');
        $metaPath = ($pdf && !$isPdf) ? $pdf : ($row['metadata_path'] ?? '');
        if ($row) {
            $this->pdo->prepare("UPDATE datasets SET status = 'archived' WHERE id = ?")->execute([$row['id']]);
        }
        $this->pdo->prepare("INSERT INTO datasets (title, category, description, deskripsi, year, tahun_data, researcher, file_path, pdf_path, metadata_path, user_id, target_divisi, status, jenis_data)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting_for_verification', ?)")
            ->execute([$f['name'], $f['category'], $desc, $desc, $tahun, $tahun, $pic, $file, $pdfPath, $metaPath, $u['id'], ($u['divisi'] ?? '') ?: null, $f['jenis']]);
        $id = $this->pdo->lastInsertId();

        (new DatasetFile($this->pdo))->addMany(intval($id), [$file]);
        $ra = [];
        foreach ((array)($_POST['ra'] ?? []) as $k => $v) {
            $v = is_array($v) ? implode('; ', array_map('trim', $v)) : trim($v);
            if ($v !== '') $ra[$k] = $v;
        }
        $extraKeys = (array)($_POST['ra_extra_k'] ?? []);
        $extraVals = (array)($_POST['ra_extra_v'] ?? []);
        foreach ($extraKeys as $idx => $ek) {
            $ek = trim((string)$ek);
            $ev = trim((string)($extraVals[$idx] ?? ''));
            if ($ek !== '' && $ev !== '') {
                $ra[$ek] = $ev;
            }
        }
        $this->pdo->prepare('UPDATE datasets SET report_answers = ? WHERE id = ?')->execute([$ra ? json_encode($ra, JSON_UNESCAPED_UNICODE) : null, $id]);
        $this->folders->saveColumns($f['id'], $cols);
        (new Log($this->pdo))->create($u['id'], $row ? 'dataset_update' : 'dataset_create', $f['name'] . ' ' . $tahun);
        header('Location: index.php?route=input&action=mine&ok=' . rawurlencode($row ? 'Data baru berhasil dikirim, versi lama diarsipkan' : 'Data berhasil dikirim, menunggu verifikator'));
        exit;
    }

    public function mine()
    {
        $folders = $this->myFolders();
        $items = [];
        $byKey = [];
        $makeKey = function ($title, $category) {
            return strtolower(trim((string)$title)) . '|' . strtolower(trim((string)$category));
        };

        foreach ($folders as $f) {
            $byKey[$makeKey($f['name'], $f['category'])] = $f;
        }

        foreach ($this->pdo->query("SELECT * FROM datasets WHERE COALESCE(status, '') != 'template' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC) as $d) {
            $key = $makeKey($d['title'] ?? '', $d['category'] ?? '');
            if (!isset($byKey[$key])) continue;
            $f = $byKey[$key];
            $csv = !empty($d['file_path']) ? DatasetFolder::readCsv($d['file_path']) : null;
            $items[] = [
                'id' => (int)$d['id'],
                'f' => $f,
                'kind' => 'report',
                'title' => $f['name'] . ' ' . $d['tahun_data'],
                'desc' => $d['description'] ?? '',
                'tahun' => (int)$d['tahun_data'],
                'isi' => $csv ? count($csv[1]) . ' baris' : '-',
                'status' => (($d['status_siklus'] ?? '') === 'turun_status' && ($d['status'] ?? '') === 'waiting_for_verification') ? 'waiting_for_revision' : $d['status'],
                'created_at' => $d['updated_at'] ?? $d['created_at'] ?? '',
                'url' => 'index.php?route=input&action=report&folder=' . $f['id'] . '&tahun=' . (int)$d['tahun_data'] . ($d['status'] === 'archived' ? '&id=' . (int)$d['id'] : ''),
            ];
        }

        foreach ($this->pdo->query('SELECT * FROM dataset_plans ORDER BY tahun DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $key = $makeKey($p['dataset_title'] ?? '', $p['category'] ?? '');
            if (!isset($byKey[$key])) continue;
            $f = $byKey[$key];
            $items[] = [
                'id' => (int)$p['id'],
                'f' => $f,
                'kind' => 'plan',
                'title' => 'Perencanaan ' . $p['tahun'] . ' - ' . $f['name'],
                'desc' => !empty($p['revision_note']) ? 'Catatan revisi: ' . $p['revision_note'] : '',
                'tahun' => (int)$p['tahun'],
                'isi' => '-',
                'status' => (($p['status_siklus'] ?? '') === 'turun_status' && ($p['status'] ?? '') === 'waiting_for_verification') ? 'waiting_for_revision' : $p['status'],
                'created_at' => $p['updated_at'] ?? $p['created_at'] ?? '',
                'url' => 'index.php?route=plan&title=' . urlencode($f['name']) . '&category=' . urlencode($f['category']) . '&tahun=' . (int)$p['tahun'],
            ];
        }

        usort($items, function ($a, $b) {
            return $b['tahun'] - $a['tahun'];
        });

        return $this->render('producer/mine', ['items' => $items, 'jenisList' => Plan::JENIS]);
    }

    public function deleteYear()
    {
        $id = intval($_POST['id'] ?? 0);
        $kind = strtolower(trim((string)($_POST['kind'] ?? '')));
        $back = 'index.php?route=input&action=mine';

        if ($id <= 0 || !in_array($kind, ['report', 'plan'], true)) {
            $this->back($back, 'Data yang akan dihapus tidak valid.');
        }

        $u = $_SESSION['user'] ?? [];
        $dc = new DatasetController($this->pdo);
        $lockedStatuses = ['approved', 'published', 'archived'];

        if ($kind === 'report') {
            $st = $this->pdo->prepare('SELECT * FROM datasets WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->back($back, 'Data pelaporan tidak ditemukan.');
            }
            if (!$dc->canManageDataset($row)) {
                $this->back($back, 'Anda tidak memiliki akses untuk menghapus data divisi lain.');
            }
            if (in_array($row['status'] ?? '', $lockedStatuses, true)) {
                $this->back($back, 'Data yang sudah Terverifikasi atau Diarsipkan tidak dapat dihapus.');
            }

            // Hapus relasi dataset terkait
            (new DatasetFile($this->pdo))->deleteByDataset($id);
            (new DatasetDoc($this->pdo))->deleteByDataset($id);
            (new DatasetPdf($this->pdo))->deleteByDataset($id);
            (new DatasetMetadata($this->pdo))->deleteByDataset($id);

            $this->pdo->prepare('DELETE FROM datasets WHERE id = ?')->execute([$id]);
            (new Log($this->pdo))->create($u['id'] ?? null, 'dataset_delete', 'Hapus pelaporan: ' . ($row['title'] ?? '') . ' ' . ($row['tahun_data'] ?? ''));

            header('Location: ' . $back . '&ok=' . rawurlencode('Data pelaporan tahun ' . ($row['tahun_data'] ?? '') . ' berhasil dihapus.'));
            exit;
        }

        // Hapus data Perencanaan (dataset_plans)
        $st = $this->pdo->prepare('SELECT * FROM dataset_plans WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->back($back, 'Data perencanaan tidak ditemukan.');
        }
        if (!$dc->canManageDataset([
            'title' => $row['dataset_title'] ?? '',
            'category' => $row['category'] ?? '',
            'target_divisi' => null,
            'user_id' => $row['user_id'] ?? null,
        ])) {
            $this->back($back, 'Anda tidak memiliki akses untuk menghapus data divisi lain.');
        }
        if (in_array($row['status'] ?? '', $lockedStatuses, true)) {
            $this->back($back, 'Data perencanaan yang sudah Terverifikasi atau Diarsipkan tidak dapat dihapus.');
        }

        $this->pdo->prepare('DELETE FROM dataset_plans WHERE id = ?')->execute([$id]);
        (new Log($this->pdo))->create($u['id'] ?? null, 'plan_delete', 'Hapus perencanaan: ' . ($row['dataset_title'] ?? '') . ' ' . ($row['tahun'] ?? ''));

        header('Location: ' . $back . '&ok=' . rawurlencode('Data perencanaan tahun ' . ($row['tahun'] ?? '') . ' berhasil dihapus.'));
        exit;
    }
}