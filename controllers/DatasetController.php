<?php
class DatasetController extends BaseController
{
    private function sanitizeFileName($name)
    {
        $name = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $name);
        return $name;
    }
    
    
    
    
    
    private function getProdusenScopeIds()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if (!in_array($role, ['produsen', 'produsen_data'])) return null;
        $myId = intval($_SESSION['user']['id'] ?? 0);
        $divisi = trim((string)($_SESSION['user']['divisi'] ?? ''));
        if ($divisi === '') return $myId ? [$myId] : [];
        $userModel = new User($this->pdo);
        $ids = $userModel->getIdsByDivisi($divisi);
        if ($myId && !in_array($myId, $ids, true)) $ids[] = $myId;
        return $ids;
    }
    
    private function getDivisiCategoryMap()
    {
        return [
            'sekretariat' => 'Sekretariat',
            'inovasi'     => 'Invensi Inovasi',
            'litbang'     => 'Litbangjirap',
        ];
    }
    
    
    private function getDivisiAllowedCategories()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if (!in_array($role, ['produsen', 'produsen_data'])) return null;
        $divisi = trim((string)($_SESSION['user']['divisi'] ?? ''));
        if ($divisi === '') return null;
        $map = $this->getDivisiCategoryMap();
        $cat = $map[$divisi] ?? null;
        return $cat ? [$cat] : null;
    }
    private function validateCategoryAllowed($categoryName)
    {
        $allowed = $this->getDivisiAllowedCategories();
        if ($allowed === null) return true;
        return in_array($categoryName, $allowed, true);
    }
    // Admin bisa mengisi dataset lintas divisi (lihat komentar di store()),
    // jadi divisi pemiliknya tidak bisa lagi diasumsikan dari session
    // uploader (yang NULL untuk super_admin). Field ini dipilih manual oleh
    // admin di form, lalu dipakai sebagai override pada resolveLingkup()
    // (lihat COALESCE(datasets.target_divisi, u.divisi) di Dataset::all()).
    private function normalizeTargetDivisi($raw)
    {
        $raw = strtolower(trim((string)$raw));
        return in_array($raw, ['sekretariat', 'inovasi', 'litbang'], true) ? $raw : null;
    }
    
    
    
    private function resolveDatasetLingkup($dataset)
    {
        $ownerDivisi = $dataset['owner_divisi'] ?? null;
        if ($ownerDivisi === null) {
            $ownerDivisi = $dataset['target_divisi'] ?? null;
        }
        if ($ownerDivisi === null && !empty($dataset['user_id'])) {
            $userModel = new User($this->pdo);
            $ownerRow = $userModel->find(intval($dataset['user_id']));
            $ownerDivisi = $ownerRow['divisi'] ?? null;
        }
        $model = new Dataset($this->pdo);
        return $model->resolveLingkup($dataset['title'] ?? '', $dataset['category'] ?? '', $ownerDivisi);
    }
    
    
    
    
    
    
    public function canManageDataset($dataset)
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if ($role === 'super_admin') return true;
        if (!in_array($role, ['produsen', 'produsen_data'])) return false;
        $allowed = $this->getDivisiAllowedCategories();
        if ($allowed === null) return true;
        $lingkup = $this->resolveDatasetLingkup($dataset);
        return in_array($lingkup, $allowed, true);
    }
    private function handleUpload($field, $allowed, $dir)
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return '';
        if ($_FILES[$field]['size'] > MAX_UPLOAD_SIZE) return '';
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES[$field]['tmp_name']);
        finfo_close($finfo);
        $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) return '';
        $base = $this->sanitizeFileName(pathinfo($_FILES[$field]['name'], PATHINFO_FILENAME));
        $filename = $base . '_' . time() . '.' . $ext;
        $target = $dir . '/' . $filename;
        if (!move_uploaded_file($_FILES[$field]['tmp_name'], $target)) return '';
        return $filename;
    }
    private function handleUploadMany($field, $allowed, $dir)
    {
        if (!isset($_FILES[$field])) return [];
        $f = $_FILES[$field];
        $names = $f['name'] ?? null;
        if (!is_array($names)) {
            $single = $this->handleUpload($field, $allowed, $dir);
            return $single !== '' ? [$single] : [];
        }
        $result = [];
        $count = count($names);
        for ($i = 0; $i < $count; $i++) {
            $name = trim((string)($f['name'][$i] ?? ''));
            $err = intval($f['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($name === '' || $err === UPLOAD_ERR_NO_FILE) continue;
            if ($err !== UPLOAD_ERR_OK) return ['__error__' => 'Upload file gagal: ' . $name];
            $size = intval($f['size'][$i] ?? 0);
            if ($size > MAX_UPLOAD_SIZE) return ['__error__' => 'Ukuran file terlalu besar: ' . $name];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) return ['__error__' => 'Ekstensi tidak diizinkan: ' . $name];
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $name);
            $target = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $filename;
            if (!move_uploaded_file($f['tmp_name'][$i], $target)) return ['__error__' => 'Gagal menyimpan file: ' . $name];
            $result[] = $filename;
        }
        return $result;
    }
    private function uploadErrorMessage($field, $allowed)
    {
        if (!isset($_FILES[$field])) return '';
        $name = trim((string)($_FILES[$field]['name'] ?? ''));
        $err = intval($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($name === '' || $err === UPLOAD_ERR_NO_FILE) return '';
        if ($err !== UPLOAD_ERR_OK) {
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return 'Ukuran file terlalu besar';
            if ($err === UPLOAD_ERR_PARTIAL) return 'Upload file tidak lengkap';
            if ($err === UPLOAD_ERR_NO_TMP_DIR) return 'Folder temporary tidak tersedia';
            if ($err === UPLOAD_ERR_CANT_WRITE) return 'Gagal menyimpan file';
            if ($err === UPLOAD_ERR_EXTENSION) return 'Upload diblokir oleh ekstensi';
            return 'Upload file gagal';
        }
        $size = intval($_FILES[$field]['size'] ?? 0);
        if ($size > MAX_UPLOAD_SIZE) {
            return 'Ukuran file melebihi batas ' . intval(MAX_UPLOAD_SIZE / (1024 * 1024)) . 'MB';
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            return 'Ekstensi file tidak diizinkan: .' . $ext;
        }
        return 'Gagal menyimpan file yang diupload';
    }
    public function index()
    {
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $lingkupFilter = isset($_GET['category']) ? trim($_GET['category']) : '';
        $model = new Dataset($this->pdo);
        
        
        
        
        $datasets = $model->all($search, '', '');
        if ($lingkupFilter !== '') {
            $datasets = array_values(array_filter($datasets, function ($d) use ($model, $lingkupFilter) {
                return $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null) === $lingkupFilter;
            }));
        }
        $groupedByTitle = $model->groupByLingkupTitle($datasets);
        $canManageItem = function ($dataset) {
            return $this->canManageDataset($dataset);
        };
        return $this->render('dataset/index', [
            'datasets' => $datasets,
            'groupedByTitle' => $groupedByTitle,
            'search' => $search,
            'category' => $lingkupFilter,
            'canManageItem' => $canManageItem,
        ]);
    }
    public function years()
    {
        $title = trim($_GET['title'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $datasetAction = strtolower(trim($_GET['dataset_action'] ?? 'detail'));
        if (!in_array($datasetAction, ['detail', 'edit'])) $datasetAction = 'detail';
        if ($title === '' || $category === '') {
            header('Location: index.php?route=dataset');
            exit;
        }
        $model = new Dataset($this->pdo);
        
        
        $allDatasets = $model->all('', '', '');
        $filtered = array_values(array_filter($allDatasets, function ($d) use ($title, $category, $model) {
            return trim((string)($d['title'] ?? '')) === $title
                && $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null) === $category;
        }));
      
        $byYear = [];
        foreach ($filtered as $d) {
            $year = intval($d['year'] ?? $d['tahun_data'] ?? 0);
            $yearKey = ($year > 0) ? (string)$year : 'Tanpa Tahun';
            if (!isset($byYear[$yearKey])) $byYear[$yearKey] = [];
            $byYear[$yearKey][] = $d;
        }
        krsort($byYear, SORT_NATURAL);
        
        
        $maxYear = 0;
        foreach (array_keys($byYear) as $yearKey) {
            $yi = intval($yearKey);
            if ($yi > $maxYear) $maxYear = $yi;
        }
        $totalData = count($filtered);
        $categoryId = 0;
        if (!empty($filtered)) {
            $categoryId = intval($filtered[0]['category_id'] ?? 0);
        }
        $canManageItem = function ($dataset) {
            return $this->canManageDataset($dataset);
        };
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        $allowedCategories = $this->getDivisiAllowedCategories();
        $canAddNew = ($role === 'super_admin') || ($allowedCategories === null ? in_array($role, ['produsen', 'produsen_data'], true) : in_array($category, $allowedCategories, true));
        $themeDesc = '';
        foreach ($filtered as $fd) {
            if (strtolower(trim((string)($fd['status'] ?? ''))) !== 'archived') {
                $cand = trim((string)($fd['deskripsi'] ?? $fd['description'] ?? ''));
                if ($cand !== '') {
                    $themeDesc = $cand;
                    break;
                }
            }
        }
        if ($themeDesc === '' && !empty($filtered)) {
            $themeDesc = trim((string)($filtered[0]['deskripsi'] ?? $filtered[0]['description'] ?? ''));
        }
        return $this->render('dataset/years', [
            'title' => $title,
            'category' => $category,
            'categoryId' => $categoryId,
            'datasetAction' => $datasetAction,
            'byYear' => $byYear,
            'maxYear' => $maxYear,
            'totalData' => $totalData,
            'canManageItem' => $canManageItem,
            'canAddNew' => $canAddNew,
            'themeDesc' => $themeDesc,
        ]);
    }
    public function approvals()
    {
        if (!isset($_SESSION['user']['role']) || strtolower(trim($_SESSION['user']['role'])) !== 'verifikator') {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $stmt = $this->pdo->query("SELECT d.*, u.name AS uploader FROM datasets d LEFT JOIN users u ON u.id = d.user_id WHERE COALESCE(d.status, '') != 'template' ORDER BY d.created_at DESC");
        $rows = $stmt->fetchAll();
        return $this->render('admin/approvals', ['datasets' => $rows]);
    }
    public function approve()
    {
        if (!isset($_SESSION['user']['role']) || strtolower(trim($_SESSION['user']['role'])) !== 'verifikator') {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $id = intval($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        if ($id > 0) {
            $stmt = $this->pdo->prepare("UPDATE datasets SET status = 'approved', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $revModel = new Revision($this->pdo);
            $active = $revModel->getActiveByDataset($id);
            if ($active) {
                $revModel->approve($active['id']);
            }
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_approve', "dataset:$id\n$note");
        }
        header('Location: index.php?route=approvals&ok=1');
        exit;
    }
    public function revise()
    {
        if (!isset($_SESSION['user']['role']) || strtolower(trim($_SESSION['user']['role'])) !== 'verifikator') {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $id = intval($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        $deadlineDate = trim($_POST['deadline_date'] ?? '');
        $deadlineTime = trim($_POST['deadline_time'] ?? '');
        if ($id > 0 && $note !== '') {
            $deadlineAt = null;
            if ($deadlineDate !== '') {
                $deadlineAt = $deadlineDate . ' ' . ($deadlineTime ?: '23:59') . ':00';
            }
            $stmt = $this->pdo->prepare("UPDATE datasets SET status = 'waiting_for_revision', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $revModel = new Revision($this->pdo);
            $revModel->create([
                'dataset_id' => $id,
                'requested_by' => $_SESSION['user']['id'] ?? null,
                'note' => $note,
                'deadline_at' => $deadlineAt,
                'status' => 'not_revised_yet'
            ]);
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_revise', "dataset:$id\n$note");
        }
        header('Location: index.php?route=approvals&ok=1');
        exit;
    }
    private function requireVerifikator()
    {
        if (!isset($_SESSION['user']['role']) || strtolower(trim($_SESSION['user']['role'])) !== 'verifikator') {
            header('Location: index.php?route=dashboard');
            exit;
        }
    }
    public function approvalDetail()
    {
        $this->requireVerifikator();
        $id = intval($_GET['id'] ?? 0);
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset) {
            header('Location: index.php?route=approvals');
            exit;
        }
        $metaModel = new DatasetMetadata($this->pdo);
        $meta = $metaModel->getByDataset($id);
                // Data produsen: jawaban formulir pelaporan tersimpan di kolom report_answers.
        $ra = json_decode((string)($dataset['report_answers'] ?? ''), true);
        if (is_array($ra)) {
            foreach ($ra as $label => $value) {
                $meta[] = ['nama_field' => $label, 'nilai_field' => is_array($value) ? implode('; ', $value) : $value];
            }
        }
        $uploader = null;
        if (!empty($dataset['user_id'])) {
            $userModel = new User($this->pdo);
            $uploader = $userModel->find($dataset['user_id']);
        }
        $names = [];
        $df = new DatasetFile($this->pdo);
        foreach ($df->getByDataset($id) as $r) $names[] = trim((string)($r['file_path'] ?? ''));
        $dp = new DatasetPdf($this->pdo);
        foreach ($dp->getByDataset($id) as $r) $names[] = trim((string)($r['file_path'] ?? ''));
        $dd = new DatasetDoc($this->pdo);
        foreach ($dd->getByDataset($id) as $r) $names[] = trim((string)($r['file_path'] ?? ''));
        foreach (['file_path', 'pdf_path', 'metadata_path'] as $col) {
            $names[] = trim((string)($dataset[$col] ?? ''));
        }
        $files = [];
        foreach ($names as $n) {
            if ($n === '' || isset($files[$n])) continue;
            $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
            $files[$n] = ['name' => $n, 'ext' => $ext, 'isPdf' => ($ext === 'pdf')];
        }
        $revModel = new Revision($this->pdo);
        $perluRevisi = SiklusDataset::needsRevision($dataset);
        $activeRevision = null;
        if ($perluRevisi) {
            $stmt = $this->pdo->prepare('SELECT r.*, u.name AS requestor_name FROM dataset_revisions r LEFT JOIN users u ON u.id = r.requested_by WHERE r.dataset_id = ? AND r.status = ? ORDER BY r.id DESC LIMIT 1');
            $stmt->execute([$id, 'not_revised_yet']);
            $activeRevision = $stmt->fetch() ?: null;
        }
        $datasetTables = [];
        $maxRows = 200;
        foreach ($files as $f) {
            $ext = $f['ext'];
            if (!in_array($ext, ['csv', 'xls', 'xlsx'], true)) continue;
            $file = $f['name'];
            $cleanRel = ltrim(str_replace('\\', '/', $file), '/');
            $baseName = basename($cleanRel);
            $candidates = [
                rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . $baseName,
                rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . $cleanRel,
                __DIR__ . '/../' . $cleanRel,
                __DIR__ . '/../uploads/' . $baseName,
                __DIR__ . '/../uploads/datasets/' . $baseName,
            ];
            $path = '';
            foreach ($candidates as $cand) {
                if (is_file($cand)) {
                    $path = $cand;
                    break;
                }
            }
            $table = ['file' => $file, 'ext' => $ext];

            if ($path === '') {
                $table['error'] = 'File tidak ditemukan di server (' . $baseName . ').';
                $datasetTables[] = $table;
                continue;
            }

            if ($ext === 'csv') {
                $fh = fopen($path, 'r');
                if ($fh === false) {
                    $table['error'] = 'Gagal membaca file CSV.';
                    $datasetTables[] = $table;
                    continue;
                }
                $firstLine = fgets($fh);
                $delim = (substr_count((string)$firstLine, ';') > substr_count((string)$firstLine, ',')) ? ';' : ',';
                rewind($fh);

                $header = fgetcsv($fh, 0, $delim);
                if (!$header) {
                    fclose($fh);
                    $table['error'] = 'Header CSV kosong.';
                    $datasetTables[] = $table;
                    continue;
                }
                $header = array_map(function ($h) {
                    $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
                    return trim($h);
                }, $header);

                $rows = [];
                $totalRows = 0;
                while (($row = fgetcsv($fh, 0, $delim)) !== false) {
                    if (!array_filter($row, function ($v) { return trim((string)$v) !== ''; })) continue;
                    $totalRows++;
                    if (count($rows) < $maxRows) {
                        $rows[] = array_map(function ($v) { return is_null($v) ? '' : (string)$v; }, $row);
                    }
                }
                fclose($fh);
                $table['header'] = $header;
                $table['rows'] = $rows;
                $table['total_rows'] = $totalRows;
                $datasetTables[] = $table;
            } else {
                if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
                    $table['error'] = 'Library PhpSpreadsheet belum terpasang.';
                    $datasetTables[] = $table;
                    continue;
                }
                require_once __DIR__ . '/../vendor/autoload.php';
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
                    $reader->setReadDataOnly(true);
                    $spreadsheet = $reader->load($path);
                    $sheet = $spreadsheet->getSheet(0);
                    $data = $sheet ? $sheet->toArray(null, true, true, false) : [];
                    if (!$data) {
                        $table['error'] = 'Sheet kosong.';
                        $datasetTables[] = $table;
                        continue;
                    }
                    $header = array_map(function ($h) { return trim((string)$h); }, $data[0]);
                    $rows = [];
                    $totalRows = max(0, count($data) - 1);
                    for ($i = 1; $i < count($data) && count($rows) < $maxRows; $i++) {
                        $rows[] = array_map(function ($v) { return is_null($v) ? '' : (string)$v; }, $data[$i]);
                    }
                    $table['header'] = $header;
                    $table['rows'] = $rows;
                    $table['total_rows'] = $totalRows;
                    $datasetTables[] = $table;
                } catch (\Throwable $e) {
                    $table['error'] = 'Gagal membaca file Excel.';
                    $datasetTables[] = $table;
                }
            }
        }

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM dataset_revisions WHERE dataset_id = ?');
        $stmt->execute([$id]);
        $pernahRevisi = intval($stmt->fetchColumn()) > 0;
        return $this->render('admin/approval_detail', [
            'topbarBackUrl' => 'index.php?route=approvals',
            'dataset' => $dataset,
            'meta' => $meta,
            'uploader' => $uploader,
            'files' => array_values($files),
            'datasetTables' => $datasetTables,
            'curKey' => SiklusDataset::current($dataset),
            'perluRevisi' => $perluRevisi,
            'pernahRevisi' => $pernahRevisi,
            'activeRevision' => $activeRevision,
        ]);
    }
    public function updateStatus()
    {
        $this->requireVerifikator();
        $id = intval($_POST['id'] ?? 0);
        $stage = (string)($_POST['stage'] ?? '');
        $stages = SiklusDataset::stages();
        $back = 'index.php?route=approvals&action=show&id=' . $id;
        $model = new Dataset($this->pdo);
        $dataset = $id > 0 ? $model->find($id) : null;
        if (!$dataset || !isset($stages[$stage])) {
            header('Location: index.php?route=approvals');
            exit;
        }
                $revisi = !empty($_POST['perlu_revisi']) && !in_array($stage, SiklusDataset::noRevisionStages(), true);
        $note = trim($_POST['note'] ?? '');
        if ($revisi && $note === '') {
            header('Location: ' . $back . '&err=' . rawurlencode('Tulis catatan revisi sebelum menyimpan.'));
            exit;
        }
        $keys = array_keys($stages);
        $idx = array_search($stage, $keys, true);
        $changed = (SiklusDataset::current($dataset) !== $stage) || (SiklusDataset::needsRevision($dataset) !== $revisi) || $revisi;
        $sets = [];
        foreach ($keys as $i => $k) {
            $col = $stages[$k]['col'];
            if ($i > $idx) {
                $sets[] = "$col = NULL";
            } elseif ($i === $idx && $changed) {
                $sets[] = "$col = NOW()";
                        } elseif (!in_array($k, ['proses_verifikasi_kembali', 'turun_status'], true)) {
                $sets[] = "$col = COALESCE($col, NOW())";
            }
        }
        $legacy = ($stage === 'disetujui') ? 'approved' : ($revisi ? 'waiting_for_revision' : 'waiting_for_verification');
        $stmt = $this->pdo->prepare('UPDATE datasets SET status_siklus = ?, status = ?, updated_at = NOW(), ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute([$stage, $legacy, $id]);
        $revModel = new Revision($this->pdo);
        $log = new Log($this->pdo);
        $userId = $_SESSION['user']['id'] ?? null;
        $active = $revModel->getActiveByDataset($id);
            if ($stage === 'disetujui') {
            if ($active) $revModel->approve($active['id']);
            $log->create($userId, 'dataset_approve', "dataset:$id\nstatus:$stage");
        } elseif ($revisi) {
            $deadlineDate = trim($_POST['deadline_date'] ?? '');
            $deadlineTime = trim($_POST['deadline_time'] ?? '');
            $deadlineAt = $deadlineDate !== '' ? $deadlineDate . ' ' . ($deadlineTime ?: '23:59') . ':00' : null;
            if ($active && $active['status'] === 'not_revised_yet') {
                $upd = $this->pdo->prepare('UPDATE dataset_revisions SET note = ?, deadline_at = ?, requested_by = ?, updated_at = NOW() WHERE id = ?');
                $upd->execute([$note, $deadlineAt, $userId, $active['id']]);
            } else {
                $revModel->create([
                    'dataset_id' => $id,
                    'requested_by' => $userId,
                    'note' => $note,
                    'deadline_at' => $deadlineAt,
                    'status' => 'not_revised_yet'
                ]);
            }
            $log->create($userId, 'dataset_revise', "dataset:$id\nstatus:$stage\n$note");
        } else {
            $log->create($userId, 'dataset_status', "dataset:$id\nstatus:$stage");
        }
        header('Location: ' . $back . '&ok=1');
        exit;
    }
    public function submitRevision()
    {
        if (!isset($_SESSION['user']['role']) || !in_array(strtolower(trim($_SESSION['user']['role'])), ['produsen', 'produsen_data'])) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: index.php?route=revisions&error_msg=' . rawurlencode('Dataset tidak valid'));
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset || !DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user'])) {
            header('Location: index.php?route=revisions&error_msg=' . rawurlencode('Anda tidak memiliki akses ke dataset ini'));
            exit;
        }
        $revModel = new Revision($this->pdo);
        $revision = $revModel->getActiveByDataset($id);
        if (!$revision || $revision['status'] !== 'not_revised_yet') {
            header('Location: index.php?route=revisions&error_msg=' . rawurlencode('Tidak ada permintaan revisi yang aktif'));
            exit;
        }
        $allowedFile = ['pdf', 'xls', 'xlsx', 'csv', 'zip', 'doc', 'docx'];
        $files = $this->handleUploadMany('file', $allowedFile, UPLOAD_DATASETS_PATH);
        if (isset($files['__error__'])) {
            header('Location: index.php?route=revisions&error_msg=' . rawurlencode($files['__error__']));
            exit;
        }
        if ($files) {
            $df = new DatasetFile($this->pdo);
            $df->deleteByDataset($id); // <-- HAPUS daftar file lama
            $df->addMany($id, $files);
            $stmt = $this->pdo->prepare("UPDATE datasets SET file_path = ?, status = 'waiting_for_verification', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$files[count($files) - 1], $id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE datasets SET status = 'waiting_for_verification', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
        }
        $revModel->submit($revision['id']); $this->pdo->prepare("UPDATE datasets SET status_siklus = 'proses_verifikasi_kembali', verifikasi_kembali_at = NOW(), disetujui_at = NULL, turun_status_at = NULL WHERE id = ?")->execute([$id]);
        $log = new Log($this->pdo);
        $log->create($_SESSION['user']['id'], 'dataset_submit_revision', "dataset:$id");
        header('Location: index.php?route=revisions&ok=1&ok_msg=' . rawurlencode('Revisi berhasil dikirim'));
        exit;
    }
    public function create()
    {
        $kategoriModel = new Kategori($this->pdo);
        $schemaModel = new MetadataSchema($this->pdo);
        $categories = $kategoriModel->all();
        $allowed = $this->getDivisiAllowedCategories();
        if ($allowed !== null) {
            $categories = array_values(array_filter($categories, function ($c) use ($allowed) {
                return in_array($c['nama_kategori'], $allowed, true);
            }));
        }
        $categoryId = intval($_GET['category_id'] ?? 0);
        
        $schema = $schemaModel->getByKategori($categoryId);
        $selectedCategoryName = '';
        if ($categoryId) {
            foreach ($categories as $c) {
                if ($c['id'] == $categoryId) {
                    $selectedCategoryName = $c['nama_kategori'];
                    break;
                }
            }
        }
        $prefillTitle = trim($_GET['title'] ?? '');
        $planModel = new Plan($this->pdo);
        $planJenisList = $planModel->jenisList();
        $laporJenis = in_array($_GET['lapor_jenis'] ?? '', $planJenisList, true) ? $_GET['lapor_jenis'] : $planJenisList[0];
        $laporSections = $planModel->getTemplate('lapor:' . $laporJenis) ?: Plan::defaultReportSpec();
        $laporCsv = $planModel->getCsv($laporJenis) ?: ['cols' => ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'], 'rows' => []];
        return $this->render('dataset/create', [
            'categories' => $categories,
            'categoryId' => $categoryId,
            'schema' => $schema,
            'selectedCategoryName' => $selectedCategoryName,
            'prefillTitle' => $prefillTitle,
            'planJenisList' => $planJenisList,
            'laporJenis' => $laporJenis,
            'laporSections' => $laporSections,
            'laporCsv' => $laporCsv,
        ]);
    }
    
    
    
    
    private function parseMetricPairs()
    {
        $types = $_POST['metric_type'] ?? [];
        $newTypes = $_POST['metric_type_new'] ?? [];
        $values = $_POST['metric_value'] ?? [];
        $iconSources = $_POST['metric_icon_source'] ?? [];
        $iconBuiltins = $_POST['metric_icon_builtin'] ?? [];
        $iconFiles = $_FILES['metric_icon_file'] ?? null;

        if (!is_array($types)) $types = [$types];
        if (!is_array($newTypes)) $newTypes = [$newTypes];
        if (!is_array($values)) $values = [$values];
        if (!is_array($iconSources)) $iconSources = [$iconSources];
        if (!is_array($iconBuiltins)) $iconBuiltins = [$iconBuiltins];

        $allowed = array_keys(Dataset::dashboardMetricOptions());
        $byType = [];
        $iconErrors = [];
        $count = max(count($types), count($values));

        for ($i = 0; $i < $count; $i++) {
            $t = trim((string)($types[$i] ?? ''));
            $vRaw = trim((string)($values[$i] ?? ''));

            // Normalisasi koma menjadi titik (misal "3,91" -> "3.91")
            $vNormalized = str_replace(',', '.', $vRaw);

            if ($t === '' || $vNormalized === '' || !is_numeric($vNormalized)) continue;

            if ($t === '__new__') {
                $newLabel = trim((string)($newTypes[$i] ?? ''));
                if ($newLabel === '') continue;

                $uploadedIcon = null;
                if (is_array($iconFiles) && isset($iconFiles['name'][$i])) {
                    $uploadedIcon = [
                        'name'     => $iconFiles['name'][$i],
                        'type'     => $iconFiles['type'][$i] ?? '',
                        'tmp_name' => $iconFiles['tmp_name'][$i] ?? '',
                        'error'    => $iconFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                        'size'     => $iconFiles['size'][$i] ?? 0,
                    ];
                }
                $iconRes = Dataset::resolveMetricIconInput(
                    $iconSources[$i] ?? 'builtin',
                    $iconBuiltins[$i] ?? 'bi-graph-up',
                    $uploadedIcon
                );
                if (!empty($iconRes['error'])) {
                    $iconErrors[] = $newLabel . ': ' . $iconRes['error'];
                }

                $createdKey = Dataset::addCustomMetricType(
                    $newLabel,
                    $iconRes['icon'],
                    null,
                    $iconRes['icon_type']
                );
                if (!$createdKey) continue;
                $t = $createdKey;
                if (!in_array($t, $allowed, true)) $allowed[] = $t;
            }

            if (!in_array($t, $allowed, true)) continue;

            // Gunakan floatval (bukan intval) agar angka desimal tetap utuh
            $v = round(floatval($vNormalized), 4);
            if ($v < 0) continue;

            if (!isset($byType[$t])) $byType[$t] = 0.0;
            $byType[$t] = round($byType[$t] + $v, 4);
        }

        if (!empty($iconErrors)) {
            $_SESSION['flash_warning'] = 'Jenis Data Cepat baru berhasil dibuat dengan ikon bawaan karena: ' . implode('; ', $iconErrors);
        }

        $pairs = [];
        foreach ($byType as $t => $v) {
            $pairs[] = ['metric_type' => $t, 'metric_value' => $v];
        }
        return $pairs;
    }
    public function store()
    {
        
        
        
        
        $dupTitle = trim($_POST['title'] ?? '');
        $dupCategory = trim($_POST['category'] ?? '');
        if ($dupCategory === '') {
            $dupCategoryId = intval($_POST['category_id'] ?? 0);
            if ($dupCategoryId > 0) {
                $kategoriModelDup = new Kategori($this->pdo);
                $dupCatRow = $kategoriModelDup->find($dupCategoryId);
                if (!empty($dupCatRow['nama_kategori'])) $dupCategory = (string)$dupCatRow['nama_kategori'];
            }
        }
        $dupTahun = intval($_POST['tahun_data'] ?? 0);
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        $targetDivisi = ($role === 'super_admin')
            ? $this->normalizeTargetDivisi($_POST['target_divisi'] ?? '')
            : null;
        if ($dupTitle !== '' && $dupTahun > 0) {
            $dupModelCheck = new Dataset($this->pdo);
            $dupOwnerDivisi = $targetDivisi ?? ($_SESSION['user']['divisi'] ?? null);
            $dupRow = $dupModelCheck->findDuplicateByLingkup($dupTitle, $dupCategory, $dupOwnerDivisi, $dupTahun);
            if ($dupRow) {
                $msg = 'Data tahun ' . $dupTahun . ' untuk tema "' . $dupTitle . '" sudah ada. Silakan edit data yang sudah ada, atau isi tahun lain.';
                header('Location: index.php?route=dataset&action=edit&id=' . intval($dupRow['id']) . '&error_msg=' . rawurlencode($msg));
                exit;
            }
        }
        $allowedFile = ['xls', 'xlsx', 'csv', 'zip', 'doc', 'docx'];
        $files = $this->handleUploadMany('file', $allowedFile, UPLOAD_DATASETS_PATH);
        if (isset($files['__error__'])) {
            header('Location: index.php?route=dataset&action=create&error_msg=' . rawurlencode($files['__error__']));
            exit;
        }
        $file = $files ? $files[count($files) - 1] : '';
        $allowedDocs = ['doc', 'docx'];
        $docs = $this->handleUploadMany('metadata', $allowedDocs, UPLOAD_DATASETS_PATH);
        if (isset($docs['__error__'])) {
            $catId = intval($_POST['category_id'] ?? 0);
            $loc = 'index.php?route=dataset&action=create';
            if ($catId > 0) $loc .= '&category_id=' . $catId;
            $loc .= '&error_msg=' . rawurlencode($docs['__error__']);
            header('Location: ' . $loc);
            exit;
        }
        $meta = $docs ? $docs[count($docs) - 1] : '';
        $allowedPdf = ['pdf'];
        $pdfs = $this->handleUploadMany('pdf', $allowedPdf, UPLOAD_DATASETS_PATH);
        if (isset($pdfs['__error__'])) {
            $catId = intval($_POST['category_id'] ?? 0);
            $loc = 'index.php?route=dataset&action=create';
            if ($catId > 0) $loc .= '&category_id=' . $catId;
            $loc .= '&error_msg=' . rawurlencode($pdfs['__error__']);
            header('Location: ' . $loc);
            exit;
        }
        $pdfPath = $pdfs ? $pdfs[count($pdfs) - 1] : '';
        $categoryId = intval($_POST['category_id'] ?? 0);
        $categoryName = trim($_POST['category'] ?? '');
        if ($categoryName === '' && $categoryId > 0) {
            $kategoriModel = new Kategori($this->pdo);
            $catRow = $kategoriModel->find($categoryId);
            if (!empty($catRow['nama_kategori'])) {
                $categoryName = (string)$catRow['nama_kategori'];
            }
        }
        if (!$this->validateCategoryAllowed($categoryName)) {
            header('Location: index.php?route=dataset&action=create&error_msg=' . rawurlencode('Anda tidak memiliki akses ke kategori tersebut'));
            exit;
        }
        $jenisData = trim($_POST['jenis_data'] ?? '');
        $tahunData = intval($_POST['tahun_data'] ?? 0);
        $instansi = trim($_POST['instansi'] ?? '');
        $freq = trim($_POST['frekuensi_update'] ?? '');
        $tglUpdate = trim($_POST['tanggal_update'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $metricPairs = $this->parseMetricPairs($_POST, $_FILES);
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'category' => $categoryName,
            'description' => $deskripsi ?: trim($_POST['description'] ?? ''),
            'year' => $tahunData ?: intval($_POST['year'] ?? 0),
            'agency' => $instansi ?: trim($_POST['agency'] ?? ''),
            'researcher' => trim($_POST['researcher'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'file_path' => $file,
            'metadata_path' => $meta,
            'pdf_path' => $pdfPath,
            'user_id' => $_SESSION['user']['id'] ?? null,
            'target_divisi' => $targetDivisi
        ];
        if ($categoryId > 0) $data['category_id'] = $categoryId;
        $model = new Dataset($this->pdo);
        $model->create($data);
        $datasetId = $this->pdo->lastInsertId();
        if ($datasetId && $files) {
            $df = new DatasetFile($this->pdo);
            $df->addMany(intval($datasetId), $files);
        }
        if ($datasetId && $docs) {
            $dd = new DatasetDoc($this->pdo);
            $dd->addMany(intval($datasetId), $docs);
        }
        if ($datasetId && $pdfs) {
            $dp = new DatasetPdf($this->pdo);
            $dp->addMany(intval($datasetId), $pdfs);
        }
        if ($datasetId) {
            $initialStatus = ($role === 'super_admin') ? 'template' : 'waiting_for_verification';
            $stmt = $this->pdo->prepare("UPDATE datasets SET status = ?, jenis_data = ?, tahun_data = ?, instansi = ?, frekuensi_update = ?, tanggal_update = ?, deskripsi = ? WHERE id = ?");
            $stmt->execute([$initialStatus, $jenisData, $tahunData ?: null, $instansi, $freq, $tglUpdate ?: null, $deskripsi, intval($datasetId)]);
        }
        
        $kv = [];
        foreach ($_POST as $k => $v) {
            if (strpos($k, 'meta_') === 0) {
                $fieldName = substr($k, 5);
                $kv[$fieldName] = is_array($v) ? json_encode($v) : $v;
            }
        }
        if ($kv) {
            $metaModel = new DatasetMetadata($this->pdo);
            $metaModel->saveFields(intval($datasetId), $kv);
        }
        // Simpan alur pelaporan data (Template CSV + Isian Formulir) jika dikirim dari form Tambah Dataset
        $laporJenisPost = trim($_POST['lapor_jenis'] ?? '');
        if ($laporJenisPost !== '') {
            $planModelStore = new Plan($this->pdo);
            if (in_array($laporJenisPost, $planModelStore->jenisList(), true)) {
                $csvCols = array_values(array_filter(array_map('trim', (array)($_POST['lapor_cols'] ?? [])), 'strlen'));
                if ($csvCols) {
                    $csvRows = [];
                    foreach ((json_decode($_POST['lapor_rows'] ?? '[]', true) ?: []) as $r) {
                        $r = array_slice(array_pad(array_map('trim', array_map('strval', (array)$r)), count($csvCols), ''), 0, count($csvCols));
                        if (implode('', $r) !== '') $csvRows[] = $r;
                    }
                    $planModelStore->saveCsv($laporJenisPost, $csvCols, $csvRows);
                }
                $cleanSections = [];
                foreach ((json_decode($_POST['lapor_sections'] ?? '[]', true) ?: []) as $s) {
                    $qs = [];
                    foreach (($s[1] ?? []) as $q) {
                        $label = trim($q[0] ?? '');
                        $type = in_array($q[1] ?? '', ['text', 'textarea', 'radio', 'checkbox', 'date', 'file'], true) ? $q[1] : 'text';
                        if ($label === '') continue;
                        $opts = in_array($type, ['radio', 'checkbox'], true) ? array_values(array_filter(array_map('trim', (array)($q[2] ?? [])), 'strlen')) : '';
                        $qs[] = [$label, $type, $opts === [] ? ['Opsi 1'] : $opts];
                    }
                    if (trim($s[0] ?? '') !== '' && $qs) $cleanSections[] = [trim($s[0]), $qs];
                }
                if ($cleanSections) {
                    $planModelStore->saveTemplate('lapor:' . $laporJenisPost, $cleanSections);
                }
            }
        }
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_create', $data['title']);
        }
        header('Location: index.php?route=dataset&ok=1&ok_msg=' . rawurlencode('Dataset berhasil ditambahkan'));
        exit;
    }
    public function edit()
    {
        $id = intval($_GET['id'] ?? 0);
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset) {
            header('Location: index.php?route=dataset');
            exit;
        }
        if (!$this->canManageDataset($dataset)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses ke dataset divisi lain'));
            exit;
        }
        $df = new DatasetFile($this->pdo);
        $datasetFiles = $df->getByDataset($id);
        $dd = new DatasetDoc($this->pdo);
        $datasetDocs = $dd->getByDataset($id);
        $dp = new DatasetPdf($this->pdo);
        $datasetPdfs = $dp->getByDataset($id);
        $allowedCategories = $this->getDivisiAllowedCategories();
        $dm = new DatasetMetric($this->pdo);
        $datasetMetrics = $dm->getByDataset($id);

        $kategoriModel = new Kategori($this->pdo);
        $categories = $kategoriModel->all();
        if ($allowedCategories !== null) {
            $categories = array_values(array_filter($categories, function ($c) use ($allowedCategories) {
                return in_array($c['nama_kategori'], $allowedCategories, true);
            }));
        }

        $categoryId = intval($_GET['category_id'] ?? $dataset['category_id'] ?? 0);
        $selectedCategoryName = trim((string)($dataset['category'] ?? ''));
        if ($categoryId > 0) {
            foreach ($categories as $c) {
                if (intval($c['id']) === $categoryId) {
                    $selectedCategoryName = $c['nama_kategori'];
                    break;
                }
            }
        }

        $planModel = new Plan($this->pdo);
        $planJenisList = $planModel->jenisList();
        $reqLaporJenis = $_GET['lapor_jenis'] ?? ($dataset['lapor_jenis'] ?? '');
        $laporJenis = in_array($reqLaporJenis, $planJenisList, true) ? $reqLaporJenis : $planJenisList[0];
        $laporSections = $planModel->getTemplate('lapor:' . $laporJenis) ?: Plan::defaultReportSpec();
        $laporCsv = $planModel->getCsv($laporJenis) ?: ['cols' => ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'], 'rows' => []];

        return $this->render('dataset/edit', [
            'dataset' => $dataset,
            'datasetFiles' => $datasetFiles,
            'datasetDocs' => $datasetDocs,
            'datasetPdfs' => $datasetPdfs,
            'allowedCategories' => $allowedCategories,
            'datasetMetrics' => $datasetMetrics,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'selectedCategoryName' => $selectedCategoryName,
            'planJenisList' => $planJenisList,
            'laporJenis' => $laporJenis,
            'laporSections' => $laporSections,
            'laporCsv' => $laporCsv,
        ]);
    }
    public function show()
    {
        $id = intval($_GET['id'] ?? 0);
        $model = new Dataset($this->pdo);
        $dataset = $model->find($id);
        if (!$dataset) {
            header('Location: index.php?route=dataset');
            exit;
        }
        $metaModel = new DatasetMetadata($this->pdo);
        $meta = $metaModel->getByDataset($id);
        $uploader = null;
        if (!empty($dataset['user_id'])) {
            $userModel = new User($this->pdo);
            $uploader = $userModel->find($dataset['user_id']);
        }
        $df = new DatasetFile($this->pdo);
        $datasetFiles = $df->getByDataset($id);
        $dd = new DatasetDoc($this->pdo);
        $datasetDocs = $dd->getByDataset($id);
        $dp = new DatasetPdf($this->pdo);
        $datasetPdfs = $dp->getByDataset($id);
        $filesToShow = [];
        if ($datasetFiles) {
            foreach ($datasetFiles as $r) {
                $fp = trim((string)($r['file_path'] ?? ''));
                if ($fp !== '') $filesToShow[] = $fp;
            }
        } else {
            $fp = trim((string)($dataset['file_path'] ?? ''));
            if ($fp !== '') $filesToShow[] = $fp;
        }
        $datasetTables = [];
        $maxRows = 50;
        foreach ($filesToShow as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $path = UPLOAD_DATASETS_PATH . '/' . $file;
            $table = ['file' => $file];
            if (!file_exists($path)) {
                $table['error'] = 'File dataset tidak ditemukan';
                $datasetTables[] = $table;
                continue;
            }
            if ($ext === 'csv') {
                $fh = fopen($path, 'r');
                if ($fh === false) {
                    $table['error'] = 'Gagal membaca file CSV';
                    $datasetTables[] = $table;
                    continue;
                }
                $header = fgetcsv($fh);
                if (!$header) {
                    fclose($fh);
                    $table['error'] = 'Header CSV kosong';
                    $datasetTables[] = $table;
                    continue;
                }
                $header = array_map(function ($h) {
                    return trim((string)$h);
                }, $header);
                $rows = [];
                while (count($rows) < $maxRows && ($row = fgetcsv($fh)) !== false) {
                    $rows[] = array_map(function ($v) {
                        return is_null($v) ? '' : (string)$v;
                    }, $row);
                }
                fclose($fh);
                $table['header'] = $header;
                $table['rows'] = $rows;
                $datasetTables[] = $table;
            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
                    $table['error'] = 'Library PhpSpreadsheet belum terpasang (composer require phpoffice/phpspreadsheet)';
                    $datasetTables[] = $table;
                    continue;
                }
                require_once __DIR__ . '/../vendor/autoload.php';
                if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                    $table['error'] = 'Library PhpSpreadsheet belum terpasang (composer require phpoffice/phpspreadsheet)';
                    $datasetTables[] = $table;
                    continue;
                }
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
                    $reader->setReadDataOnly(true);
                    $spreadsheet = $reader->load($path);
                    $sheet = $spreadsheet->getSheet(0);
                    $data = $sheet ? $sheet->toArray(null, true, true, false) : [];
                    if (!$data || count($data) === 0) {
                        $table['error'] = 'Sheet kosong';
                        $datasetTables[] = $table;
                        continue;
                    }
                    $header = array_map(function ($h) {
                        return trim((string)$h);
                    }, $data[0]);
                    $rows = [];
                    for ($i = 1; $i < count($data) && count($rows) < $maxRows; $i++) {
                        $rows[] = array_map(function ($v) {
                            return is_null($v) ? '' : (string)$v;
                        }, $data[$i]);
                    }
                    $table['header'] = $header;
                    $table['rows'] = $rows;
                    $datasetTables[] = $table;
                } catch (Throwable $e) {
                    $raw = (string)$e->getMessage();
                    $friendly = 'Gagal membaca Excel. Pastikan file .xlsx/.xls tidak rusak.';
                    if (stripos($raw, 'ZipArchive') !== false || stripos($raw, 'zip') !== false) {
                        $friendly = 'Gagal membaca Excel. Aktifkan ekstensi PHP zip (php_zip) lalu restart Apache.';
                    } elseif (stripos($raw, 'XMLReader') !== false || stripos($raw, 'xml') !== false) {
                        $friendly = 'Gagal membaca Excel. Aktifkan ekstensi PHP xml (php_xml) lalu restart Apache.';
                    }
                    try {
                        $log = new Log($this->pdo);
                        $log->create($_SESSION['user']['id'] ?? null, 'excel_read_error', "dataset:$id\nfile:$file\n" . $raw);
                    } catch (Throwable $e2) {
                    }
                    $table['error'] = $friendly;
                    $datasetTables[] = $table;
                }
            } else {
                $table['error'] = 'Format file tidak dapat ditampilkan';
                $datasetTables[] = $table;
            }
        }
        $canManage = $this->canManageDataset($dataset);
        $canDownload = DatasetPermission::canAccess($this->pdo, $dataset, $_SESSION['user'] ?? []);
        
        
        $lingkup = $this->resolveDatasetLingkup($dataset);
        $maxYear = $model->maxYearForTheme($dataset['title'] ?? '', $lingkup);
        $datasetYear = intval($dataset['tahun_data'] ?? $dataset['year'] ?? 0);
        $statusTag = Dataset::activeStatusTag($datasetYear, $maxYear);
        return $this->render('dataset/show', ['dataset' => $dataset, 'meta' => $meta, 'uploader' => $uploader, 'datasetFiles' => $datasetFiles, 'datasetDocs' => $datasetDocs, 'datasetPdfs' => $datasetPdfs, 'datasetTables' => $datasetTables, 'canManage' => $canManage, 'canDownload' => $canDownload, 'statusTag' => $statusTag]);
    }
    public function update()
    {
        $id = intval($_POST['id'] ?? 0);
        $model = new Dataset($this->pdo);
        $existing = $model->find($id);
        if (!$existing) {
            header('Location: index.php?route=dataset');
            exit;
        }
        if (!$this->canManageDataset($existing)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses ke dataset divisi lain'));
            exit;
        }
        $allowedFile = ['xls', 'xlsx', 'csv', 'zip', 'doc', 'docx'];
        $files = $this->handleUploadMany('file', $allowedFile, UPLOAD_DATASETS_PATH);
        if (isset($files['__error__'])) {
            header('Location: index.php?route=dataset&action=edit&id=' . $id . '&error_msg=' . rawurlencode($files['__error__']));
            exit;
        }
        $file = $files ? $files[count($files) - 1] : '';
        $allowedDocs = ['doc', 'docx'];
        $docs = $this->handleUploadMany('metadata', $allowedDocs, UPLOAD_DATASETS_PATH);
        if (isset($docs['__error__'])) {
            header('Location: index.php?route=dataset&action=edit&id=' . $id . '&error_msg=' . rawurlencode($docs['__error__']));
            exit;
        }
        $meta = $docs ? $docs[count($docs) - 1] : '';
        $allowedPdf = ['pdf'];
        $pdfs = $this->handleUploadMany('pdf', $allowedPdf, UPLOAD_DATASETS_PATH);
        if (isset($pdfs['__error__'])) {
            header('Location: index.php?route=dataset&action=edit&id=' . $id . '&error_msg=' . rawurlencode($pdfs['__error__']));
            exit;
        }
        $pdfPath = $pdfs ? $pdfs[count($pdfs) - 1] : '';
        $jenisData = trim($_POST['jenis_data'] ?? $existing['jenis_data'] ?? '');
        $tahunDataRaw = $_POST['tahun_data'] ?? $existing['tahun_data'] ?? 0;
        $tahunData = intval($tahunDataRaw);
        if ($tahunData === 0) {
            $yearFallback = trim((string)($_POST['year'] ?? ''));
            if ($yearFallback !== '') {
                $tahunData = intval($yearFallback);
            }
        }
        $instansi = trim($_POST['instansi'] ?? $existing['instansi'] ?? '');
        $freq = trim($_POST['frekuensi_update'] ?? $existing['frekuensi_update'] ?? '');
        $tglUpdate = trim($_POST['tanggal_update'] ?? $existing['tanggal_update'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? $existing['deskripsi'] ?? '');
        
        
        $roleU = strtolower(trim($_SESSION['user']['role'] ?? ''));
        $targetDivisiU = ($roleU === 'super_admin' && isset($_POST['target_divisi']))
            ? $this->normalizeTargetDivisi($_POST['target_divisi'])
            : ($existing['target_divisi'] ?? null);
        $dupTitleU = trim($_POST['title'] ?? $existing['title']);
        $dupCategoryU = trim($_POST['category'] ?? $existing['category']);
        if ($dupTitleU !== '' && $tahunData > 0) {
            $dupModelCheckU = new Dataset($this->pdo);
            $dupOwnerDivisiU = $targetDivisiU ?? ($_SESSION['user']['divisi'] ?? null);
            $dupRowU = $dupModelCheckU->findDuplicateByLingkup($dupTitleU, $dupCategoryU, $dupOwnerDivisiU, $tahunData, $id);
            if ($dupRowU) {
                $msgU = 'Data tahun ' . $tahunData . ' untuk tema "' . $dupTitleU . '" sudah ada di baris lain. Gunakan tahun lain.';
                header('Location: index.php?route=dataset&action=edit&id=' . $id . '&error_msg=' . rawurlencode($msgU));
                exit;
            }
        }
        $metricPairs = $this->parseMetricPairs($_POST, $_FILES);
        $data = [
            'title' => trim($_POST['title'] ?? $existing['title']),
            'category' => trim($_POST['category'] ?? $existing['category']),
            'description' => $deskripsi ?: trim($_POST['description'] ?? $existing['description']),
            'year' => $tahunData ?: intval($_POST['year'] ?? $existing['year']),
            'agency' => $instansi ?: trim($_POST['agency'] ?? $existing['agency']),
            'researcher' => trim($_POST['researcher'] ?? $existing['researcher']),
            'location' => trim($_POST['location'] ?? $existing['location']),
            'file_path' => $file ?: $existing['file_path'],
            'metadata_path' => $meta ?: $existing['metadata_path'],
            'pdf_path' => $pdfPath ?: ($existing['pdf_path'] ?? ''),
            'target_divisi' => $targetDivisiU,
        ];
        if (!$this->validateCategoryAllowed($data['category'])) {
            header('Location: index.php?route=dataset&action=edit&id=' . $id . '&error_msg=' . rawurlencode('Anda tidak memiliki akses ke kategori tersebut'));
            exit;
        }
        $model->update($id, $data);
       if ($files) {
            $df = new DatasetFile($this->pdo);
            $df->deleteByDataset($id); // <-- HAPUS daftar file dataset lama
            $df->addMany($id, $files);
        }
        if ($docs) {
            $dd = new DatasetDoc($this->pdo);
            $dd->deleteByDataset($id); // <-- HAPUS daftar metadata doc lama
            $dd->addMany($id, $docs);
        }
        if ($pdfs) {
            $dp = new DatasetPdf($this->pdo);
            $dp->deleteByDataset($id); // <-- HAPUS daftar pdf lama
            $dp->addMany($id, $pdfs);
        }
        $stmt = $this->pdo->prepare('UPDATE datasets SET jenis_data = ?, tahun_data = ?, instansi = ?, frekuensi_update = ?, tanggal_update = ?, deskripsi = ? WHERE id = ?');
        $stmt->execute([$jenisData, $tahunData ?: null, $instansi, $freq, $tglUpdate ?: null, $deskripsi, $id]);

        $laporJenisPost = trim($_POST['lapor_jenis'] ?? '');
        if ($laporJenisPost !== '') {
            $planModelUpdate = new Plan($this->pdo);
            if (in_array($laporJenisPost, $planModelUpdate->jenisList(), true)) {
                $csvCols = array_values(array_filter(array_map('trim', (array)($_POST['lapor_cols'] ?? [])), 'strlen'));
                if ($csvCols) {
                    $csvRows = [];
                    foreach ((json_decode($_POST['lapor_rows'] ?? '[]', true) ?: []) as $r) {
                        $r = array_slice(array_pad(array_map('trim', array_map('strval', (array)$r)), count($csvCols), ''), 0, count($csvCols));
                        if (implode('', $r) !== '') $csvRows[] = $r;
                    }
                    $planModelUpdate->saveCsv($laporJenisPost, $csvCols, $csvRows);
                }
                $cleanSections = [];
                foreach ((json_decode($_POST['lapor_sections'] ?? '[]', true) ?: []) as $s) {
                    $qs = [];
                    foreach (($s[1] ?? []) as $q) {
                        $label = trim($q[0] ?? '');
                        $type = in_array($q[1] ?? '', ['text', 'textarea', 'radio', 'checkbox', 'date', 'file'], true) ? $q[1] : 'text';
                        if ($label === '') continue;
                        $opts = in_array($type, ['radio', 'checkbox'], true) ? array_values(array_filter(array_map('trim', (array)($q[2] ?? [])), 'strlen')) : '';
                        $qs[] = [$label, $type, $opts === [] ? ['Opsi 1'] : $opts];
                    }
                    if (trim($s[0] ?? '') !== '' && $qs) $cleanSections[] = [trim($s[0]), $qs];
                }
                if ($cleanSections) {
                    $planModelUpdate->saveTemplate('lapor:' . $laporJenisPost, $cleanSections);
                }
            }
        }

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_update', (string)$id);
        }
        header('Location: index.php?route=dataset&ok=1&ok_msg=' . rawurlencode('Dataset berhasil diupdate'));
        exit;
    }
    public function submitFeedback()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if (!in_array($role, ['pimpinan', 'super_admin'])) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $datasetId = intval($_POST['dataset_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $recipientRaw = trim($_POST['recipient_role'] ?? '');
        $divisi = null;
        if (strpos($recipientRaw, ':') !== false) {
            list($recipientRole, $divisi) = explode(':', $recipientRaw, 2);
            $recipientRole = strtolower(trim($recipientRole));
            $divisi = strtolower(trim($divisi));
            if (!in_array($divisi, ['sekretariat', 'inovasi', 'litbang'])) $divisi = null;
        } else {
            $recipientRole = strtolower(trim($recipientRaw));
        }
        $recipientMap = [
            'admin' => 'super_admin',
            'super_admin' => 'super_admin',
            'verifikator' => 'verifikator',
            'produsen_data' => 'produsen_data',
            'produsen' => 'produsen_data',
        ];
        $recipientRole = $recipientMap[$recipientRole] ?? '';

        
        
        
        $redirectUrl = (string)($_POST['redirect_url'] ?? '');
        $redirectUrl = str_replace(["\r", "\n"], '', $redirectUrl);
        $isSafeRedirect = (bool)preg_match('/^index\.php\?route=(catalog|dataset|feedbacks)(&|$)/', $redirectUrl);
        $fallbackUrl = 'index.php?route=dataset&action=show&id=' . $datasetId;
        $baseUrl = $isSafeRedirect ? $redirectUrl : $fallbackUrl;
        $sep = (strpos($baseUrl, '?') !== false) ? '&' : '?';

        if ($datasetId <= 0 || $message === '' || $recipientRole === '') {
            header('Location: ' . $baseUrl . $sep . 'fb=0');
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($datasetId);
        if (!$dataset) {
            header('Location: index.php?route=dataset');
            exit;
        }
        $feedback = new Feedback($this->pdo);
        $feedback->create($datasetId, $_SESSION['user']['id'], $recipientRole, $message, $divisi);
        
        
        $feedback->create($datasetId, $_SESSION['user']['id'], 'super_admin', $message);
        $feedback->create($datasetId, $_SESSION['user']['id'], 'verifikator', $message);
        $details = "dataset:" . $datasetId . "\n" . $message;
        $log = new Log($this->pdo);
        $log->create($_SESSION['user']['id'], 'feedback_dataset', $details);
        header('Location: ' . $baseUrl . $sep . 'fb=1');
        exit;
    }
    public function deleteFile()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $fileId = intval($_POST['file_id'] ?? 0);
        $datasetId = intval($_POST['dataset_id'] ?? 0);
        if ($fileId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('File tidak valid'));
            exit;
        }
        $df = new DatasetFile($this->pdo);
        $fileRow = $df->find($fileId);
        if (!$fileRow) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('File tidak ditemukan'));
            exit;
        }
        $datasetId = $datasetId > 0 ? $datasetId : intval($fileRow['dataset_id'] ?? 0);
        if ($datasetId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak valid'));
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($datasetId);
        if (!$dataset) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak ditemukan'));
            exit;
        }
        if (!$this->canManageDataset($dataset)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses'));
            exit;
        }
        $filePath = trim((string)($fileRow['file_path'] ?? ''));
        $safeFile = basename($filePath);
        $df->delete($fileId);
        $remaining = $df->getByDataset($datasetId);
        $newFilePath = $remaining ? (string)($remaining[0]['file_path'] ?? '') : '';
        $stmt = $this->pdo->prepare('UPDATE datasets SET file_path = ? WHERE id = ?');
        $stmt->execute([$newFilePath, $datasetId]);
        if ($safeFile !== '') {
            $c1 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_files WHERE file_path = ?');
            $c1->execute([$safeFile]);
            $n1 = intval(($c1->fetch()['c'] ?? 0));
            $c2 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM datasets WHERE file_path = ? OR metadata_path = ? OR pdf_path = ?');
            $c2->execute([$safeFile, $safeFile, $safeFile]);
            $n2 = intval(($c2->fetch()['c'] ?? 0));
            $c3 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_pdfs WHERE file_path = ?');
            $c3->execute([$safeFile]);
            $n3 = intval(($c3->fetch()['c'] ?? 0));
            if (($n1 + $n2 + $n3) === 0) {
                $full = rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . $safeFile;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
        header('Location: index.php?route=dataset&action=show&id=' . $datasetId . '&ok=1&ok_msg=' . rawurlencode('File dataset berhasil dihapus'));
        exit;
    }
    public function deleteDoc()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $docId = intval($_POST['doc_id'] ?? 0);
        $datasetId = intval($_POST['dataset_id'] ?? 0);
        if ($docId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dokumen tidak valid'));
            exit;
        }
        $dd = new DatasetDoc($this->pdo);
        $docRow = $dd->find($docId);
        if (!$docRow) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dokumen tidak ditemukan'));
            exit;
        }
        $datasetId = $datasetId > 0 ? $datasetId : intval($docRow['dataset_id'] ?? 0);
        if ($datasetId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak valid'));
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($datasetId);
        if (!$dataset) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak ditemukan'));
            exit;
        }
        if (!$this->canManageDataset($dataset)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses'));
            exit;
        }
        $filePath = trim((string)($docRow['file_path'] ?? ''));
        $safeFile = basename($filePath);
        $dd->delete($docId);
        $remaining = $dd->getByDataset($datasetId);
        $newMetaPath = $remaining ? (string)($remaining[0]['file_path'] ?? '') : '';
        $stmt = $this->pdo->prepare('UPDATE datasets SET metadata_path = ? WHERE id = ?');
        $stmt->execute([$newMetaPath, $datasetId]);
        if ($safeFile !== '') {
            $c1 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_docs WHERE file_path = ?');
            $c1->execute([$safeFile]);
            $n1 = intval(($c1->fetch()['c'] ?? 0));
            $c2 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM datasets WHERE file_path = ? OR metadata_path = ? OR pdf_path = ?');
            $c2->execute([$safeFile, $safeFile, $safeFile]);
            $n2 = intval(($c2->fetch()['c'] ?? 0));
            $c3 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_files WHERE file_path = ?');
            $c3->execute([$safeFile]);
            $n3 = intval(($c3->fetch()['c'] ?? 0));
            $c4 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_pdfs WHERE file_path = ?');
            $c4->execute([$safeFile]);
            $n4 = intval(($c4->fetch()['c'] ?? 0));
            if (($n1 + $n2 + $n3 + $n4) === 0) {
                $full = rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . $safeFile;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
        header('Location: index.php?route=dataset&action=show&id=' . $datasetId . '&ok=1&ok_msg=' . rawurlencode('Dokumen berhasil dihapus'));
        exit;
    }
    public function deletePdf()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: index.php?route=login');
            exit;
        }
        $pdfId = intval($_POST['pdf_id'] ?? 0);
        $datasetId = intval($_POST['dataset_id'] ?? 0);
        if ($pdfId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('File PDF tidak valid'));
            exit;
        }
        $dp = new DatasetPdf($this->pdo);
        $pdfRow = $dp->find($pdfId);
        if (!$pdfRow) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('File PDF tidak ditemukan'));
            exit;
        }
        $datasetId = $datasetId > 0 ? $datasetId : intval($pdfRow['dataset_id'] ?? 0);
        if ($datasetId <= 0) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak valid'));
            exit;
        }
        $model = new Dataset($this->pdo);
        $dataset = $model->find($datasetId);
        if (!$dataset) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Dataset tidak ditemukan'));
            exit;
        }
        if (!$this->canManageDataset($dataset)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses'));
            exit;
        }
        $filePath = trim((string)($pdfRow['file_path'] ?? ''));
        $safeFile = basename($filePath);
        $dp->delete($pdfId);
        $remaining = $dp->getByDataset($datasetId);
        $newPdfPath = $remaining ? (string)($remaining[0]['file_path'] ?? '') : '';
        $stmt = $this->pdo->prepare('UPDATE datasets SET pdf_path = ? WHERE id = ?');
        $stmt->execute([$newPdfPath, $datasetId]);
        if ($safeFile !== '') {
            $c1 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_pdfs WHERE file_path = ?');
            $c1->execute([$safeFile]);
            $n1 = intval(($c1->fetch()['c'] ?? 0));
            $c2 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM datasets WHERE file_path = ? OR metadata_path = ? OR pdf_path = ?');
            $c2->execute([$safeFile, $safeFile, $safeFile]);
            $n2 = intval(($c2->fetch()['c'] ?? 0));
            $c3 = $this->pdo->prepare('SELECT COUNT(*) AS c FROM dataset_files WHERE file_path = ?');
            $c3->execute([$safeFile]);
            $n3 = intval(($c3->fetch()['c'] ?? 0));
            if (($n1 + $n2 + $n3) === 0) {
                $full = rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . $safeFile;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
        header('Location: index.php?route=dataset&action=show&id=' . $datasetId . '&ok=1&ok_msg=' . rawurlencode('File PDF berhasil dihapus'));
        exit;
    }
    public function destroy()
    {
        $id = intval($_POST['id'] ?? 0);
        $model = new Dataset($this->pdo);
        $existing = $model->find($id);
        
        
        $backTitle = trim($_POST['title'] ?? '');
        $backCategory = trim($_POST['category'] ?? '');
        $backAction = trim($_POST['dataset_action'] ?? '');
        $backUrl = ($backTitle !== '' && $backCategory !== '')
            ? 'index.php?route=dataset&action=years&title=' . urlencode($backTitle) . '&category=' . urlencode($backCategory) . '&dataset_action=' . urlencode($backAction !== '' ? $backAction : 'edit')
            : 'index.php?route=dataset';
        if (!$existing) {
            header('Location: ' . $backUrl);
            exit;
        }
        if (!$this->canManageDataset($existing)) {
            header('Location: ' . $backUrl . (strpos($backUrl, '?') !== false ? '&' : '?') . 'error_msg=' . rawurlencode('Tidak punya akses ke dataset divisi lain'));
            exit;
        }
        
        
        $dfModel = new DatasetFile($this->pdo);
        $ddModel = new DatasetDoc($this->pdo);
        $dpModel = new DatasetPdf($this->pdo);
        $dmModel = new DatasetMetadata($this->pdo);
        $dfModel->deleteByDataset($id);
        $ddModel->deleteByDataset($id);
        $dpModel->deleteByDataset($id);
        $dmModel->deleteByDataset($id);
        $model->delete($id);

        $exTitle = trim((string)($existing['title'] ?? ''));
        $exCat = trim((string)($existing['category'] ?? ''));
        if ($exTitle !== '' && $exCat !== '') {
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM datasets WHERE title = ? AND category = ?');
            $chk->execute([$exTitle, $exCat]);
            if (intval($chk->fetchColumn()) === 0) {
                $this->pdo->prepare('DELETE FROM dataset_folders WHERE name = ? AND category = ?')->execute([$exTitle, $exCat]);
            }
        }
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_delete', (string)$id);
        }
        header('Location: ' . $backUrl . (strpos($backUrl, '?') !== false ? '&' : '?') . 'ok=1&ok_msg=' . rawurlencode('Data berhasil dihapus'));
        exit;
    }
    public function destroyTheme()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        if (!in_array($role, ['super_admin', 'produsen', 'produsen_data'])) {
            header('Location: index.php?route=dataset');
            exit;
        }
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        if ($title === '' || $category === '') {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Parameter tidak valid'));
            exit;
        }
        
        
        
        if ($role !== 'super_admin') {
            $allowed = $this->getDivisiAllowedCategories();
            if ($allowed !== null && !in_array($category, $allowed, true)) {
                header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tidak punya akses ke dataset divisi lain'));
                exit;
            }
        }
        $model = new Dataset($this->pdo);
        $allDatasets = $model->all('', '', '');
        $ids = [];
        foreach ($allDatasets as $d) {
            if (trim((string)($d['title'] ?? '')) === $title
                && $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null) === $category) {
                $ids[] = intval($d['id']);
            }
        }
        if (empty($ids)) {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Tema dataset tidak ditemukan'));
            exit;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $dfModel = new DatasetFile($this->pdo);
        $ddModel = new DatasetDoc($this->pdo);
        $dpModel = new DatasetPdf($this->pdo);
        $dmModel = new DatasetMetadata($this->pdo);
        foreach ($ids as $id) {
            $dfModel->deleteByDataset($id);
            $ddModel->deleteByDataset($id);
            $dpModel->deleteByDataset($id);
            $dmModel->deleteByDataset($id);
        }
        $stmt = $this->pdo->prepare("DELETE FROM datasets WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $deleted = $stmt->rowCount();

        $chkTheme = $this->pdo->prepare('SELECT COUNT(*) FROM datasets WHERE title = ? AND category = ?');
        $chkTheme->execute([$title, $category]);
        if (intval($chkTheme->fetchColumn()) === 0) {
            $this->pdo->prepare('DELETE FROM dataset_folders WHERE name = ? AND category = ?')->execute([$title, $category]);
        }
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_delete_theme', "$category\n$title\n" . implode(',', $ids));
        }
        header('Location: index.php?route=dataset&ok=1&ok_msg=' . rawurlencode("Tema \"$title\" berhasil dihapus ($deleted data)"));
        exit;
    }
    public function updateThemeDescription()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $datasetAction = strtolower(trim($_POST['dataset_action'] ?? 'detail'));
        if (!in_array($datasetAction, ['detail', 'edit'], true)) $datasetAction = 'detail';
        $backUrl = 'index.php?route=dataset&action=years&title=' . urlencode($title) . '&category=' . urlencode($category) . '&dataset_action=' . urlencode($datasetAction);

        if ($role !== 'super_admin') {
            header('Location: ' . $backUrl . '&error_msg=' . rawurlencode('Hanya Super Admin yang dapat mengubah deskripsi katalog.'));
            exit;
        }
        if ($title === '' || $category === '') {
            header('Location: index.php?route=dataset&error_msg=' . rawurlencode('Parameter dataset tidak valid.'));
            exit;
        }

        $desc = trim((string)($_POST['description'] ?? ''));
        $model = new Dataset($this->pdo);
        $allDatasets = $model->all('', '', '');
        $ids = [];
        foreach ($allDatasets as $d) {
            if (trim((string)($d['title'] ?? '')) === $title
                && $model->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null) === $category) {
                $ids[] = intval($d['id']);
            }
        }
        if (empty($ids)) {
            header('Location: ' . $backUrl . '&error_msg=' . rawurlencode('Dataset tidak ditemukan.'));
            exit;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$desc, $desc], $ids);
        $stmt = $this->pdo->prepare("UPDATE datasets SET description = ?, deskripsi = ?, updated_at = NOW() WHERE id IN ($placeholders)");
        $stmt->execute($params);

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'dataset_update_desc', "$category\n$title\n$desc");
        }
        header('Location: ' . $backUrl . '&ok=1&ok_msg=' . rawurlencode('Deskripsi katalog berhasil diperbarui.'));
        exit;
    }

    public function metadataTemplates()
    {
        return $this->render('dataset/metadata');
    }
}