<?php
class PlanController extends BaseController
{
    private $plan;
    public function __construct($pdo)
    {
        parent::__construct($pdo);
        $this->plan = new Plan($pdo);
    }

    private function role() { return strtolower(trim($_SESSION['user']['role'] ?? '')); }
    private function back($url, $msg = '', $key = 'ok')
    {
        header('Location: ' . $url . ($msg !== '' ? '&' . $key . '=' . rawurlencode($msg) : ''));
        exit;
    }

    // Ambil dataset tema (judul + lingkup) dan pastikan user boleh mengelolanya.
    private function theme($title, $category)
    {
        $st = $this->pdo->prepare('SELECT * FROM datasets WHERE title = ? AND category = ? ORDER BY id DESC');
        $st->execute([$title, $category]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) $this->back('index.php?route=dataset', 'Dataset tidak ditemukan', 'error_msg');
        $dc = new DatasetController($this->pdo);
        $ok = false;
        foreach ($rows as $r) if ($dc->canManageDataset($r)) { $ok = true; break; }
        if (!$ok) $this->back('index.php?route=dataset', 'Anda tidak berhak mengisi perencanaan dataset ini', 'error_msg');
        $jenis = '';
        foreach ($rows as $r) if (!empty($r['jenis_data'])) { $jenis = $r['jenis_data']; break; }
        return $jenis ?: 'Data Statistik';
    }

    public function form()
    {
        $title = trim($_GET['title'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $tahun = intval($_GET['tahun'] ?? 0);
        $jenis = $this->theme($title, $category);
        $existing = $tahun ? $this->plan->find($title, $category, $tahun) : null;
        return $this->render('dataset/plan_form', [
            'title' => $title, 'category' => $category, 'tahun' => $tahun, 'jenis' => $jenis,
            'spec' => $this->plan->spec($jenis, $title),
            'existing' => $existing,
            'answers' => $existing ? (json_decode($existing['answers'], true) ?: []) : null,
            'history' => $this->plan->listByTheme($title, $category),
        ]);
    }

    public function save()
    {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $tahun = intval($_POST['tahun'] ?? 0);
        $jenis = $this->theme($title, $category);
        $url = 'index.php?route=plan&title=' . urlencode($title) . '&category=' . urlencode($category) . '&tahun=' . $tahun;
        if ($tahun < 2000) $this->back($url, 'Pilih tahun perencanaan', 'error_msg');
        $answers = [];
        foreach (($_POST['answers'] ?? []) as $k => $v) {
            $v = is_array($v) ? implode('; ', array_map('trim', $v)) : trim($v);
            if ($v !== '') $answers[$k] = $v;
        }
        $answers['A. Identitas Produsen Data|Tahun Perencanaan'] = (string)$tahun;
        $pic = '';
        foreach ($answers as $k => $v) if (substr($k, -9) === '|Nama PIC') $pic = $v;
        if ($pic === '') $this->back($url, 'Nama PIC wajib diisi', 'error_msg');
        $this->plan->save($title, $category, $jenis, $tahun, $answers, $_SESSION['user']['id'] ?? null);
        $this->back($url, 'Perencanaan berhasil dikirim dan menunggu verifikator');
    }

    public function show()
    {
        $p = $this->plan->findById(intval($_GET['id'] ?? 0));
        if (!$p) $this->back('index.php?route=dataset', 'Perencanaan tidak ditemukan', 'error_msg');
        if ($this->role() === 'verifikator') {
        return $this->render('admin/plan_detail', ['topbarBackUrl' => 'index.php?route=plan&action=list', 'p' => $p, 'spec' => $this->plan->spec($p['jenis'] ?? '', $p['dataset_title'] ?? ''), 'answers' => json_decode($p['answers'], true) ?: [],
                'curKey' => SiklusDataset::current($p), 'perluRevisi' => SiklusDataset::needsRevision($p), 'pernahRevisi' => !empty($p['pernah_revisi'])]);
        }
        return $this->render('dataset/plan_show', ['p' => $p, 'answers' => json_decode($p['answers'], true) ?: [],
            'canVerify' => ($this->role() === 'verifikator')]);
    }

        public function updateStatus()
    {
        if ($this->role() !== 'verifikator') $this->back('index.php?route=dataset', 'Tidak punya akses', 'error_msg');
        $id = intval($_POST['id'] ?? 0);
        $stage = (string)($_POST['stage'] ?? '');
        $revisi = !empty($_POST['perlu_revisi']) && !in_array($stage, SiklusDataset::noRevisionStages(), true);
        $note = trim($_POST['note'] ?? '');
        $url = 'index.php?route=plan&action=show&id=' . $id;
        if (!$this->plan->findById($id) || !isset(SiklusDataset::stages()[$stage])) $this->back('index.php?route=plan&action=list', 'Perencanaan tidak ditemukan', 'error_msg');
        if ($revisi && $note === '') $this->back($url, 'Tulis catatan revisi sebelum menyimpan.', 'err');
        $this->plan->updateSiklus($id, $stage, $revisi, $note);
        $this->back($url, '1', 'ok');
    }
    public function index()
    {
        $status = $_GET['status'] ?? 'waiting_for_verification';
        $allPlans = $this->plan->listAll('');

        // Sembunyikan data lama yang berstatus "Turun status" jika sudah ada versi barunya (dataset, lingkup, tahun, & pengirim sama)
        $latestByKey = [];
        foreach ($allPlans as $row) {
            $key = strtolower(trim((string)($row['dataset_title'] ?? '')))
                . '|' . strtolower(trim((string)($row['category'] ?? '')))
                . '|' . (int)($row['tahun'] ?? 0)
                . '|' . strtolower(trim((string)($row['user_name'] ?? '')));
            $rowId = (int)($row['id'] ?? 0);
            $rowTs = !empty($row['created_at']) ? (int)strtotime((string)$row['created_at']) : 0;
            if (
                !isset($latestByKey[$key]) ||
                $rowTs > $latestByKey[$key]['ts'] ||
                ($rowTs === $latestByKey[$key]['ts'] && $rowId > $latestByKey[$key]['id'])
            ) {
                $latestByKey[$key] = ['id' => $rowId, 'ts' => $rowTs];
            }
        }
        $allPlans = array_values(array_filter($allPlans, function ($row) use ($latestByKey) {
            $key = strtolower(trim((string)($row['dataset_title'] ?? '')))
                . '|' . strtolower(trim((string)($row['category'] ?? '')))
                . '|' . (int)($row['tahun'] ?? 0)
                . '|' . strtolower(trim((string)($row['user_name'] ?? '')));
            $badgeLabel = SiklusDataset::badge($row)['label'] ?? '';
            $isTurunStatus = stripos($badgeLabel, 'turun status') !== false;
            if ($isTurunStatus && isset($latestByKey[$key]) && (int)($row['id'] ?? 0) !== $latestByKey[$key]['id']) {
                return false;
            }
            return true;
        }));

        $uploaderFilter = trim((string)($_GET['uploader'] ?? ''));
        $qFilter = trim((string)($_GET['q'] ?? ''));

        $tabCounts = [
            'waiting_for_verification' => 0,
            'waiting_for_revision' => 0,
            'approved' => 0,
            '' => 0,
        ];
        foreach ($allPlans as $row) {
            if ($uploaderFilter !== '' && trim((string)($row['user_name'] ?? '')) !== $uploaderFilter) continue;
            if ($qFilter !== '' && stripos((string)($row['dataset_title'] ?? ''), $qFilter) === false) continue;
            $tabCounts['']++;
            if (SiklusDataset::needsRevision($row)) $tabCounts['waiting_for_revision']++;
            elseif (SiklusDataset::current($row) === 'disetujui') $tabCounts['approved']++;
            else $tabCounts['waiting_for_verification']++;
        }

        $filteredPlans = array_values(array_filter($allPlans, function ($row) use ($status) {
            if ($status === '') return true;
            if (SiklusDataset::needsRevision($row)) return $status === 'waiting_for_revision';
            if (SiklusDataset::current($row) === 'disetujui') return $status === 'approved';
            return $status === 'waiting_for_verification';
        }));

        return $this->render('admin/plan_list', [
            'plans' => $filteredPlans,
            'status' => $status,
            'tabCounts' => $tabCounts,
        ]);
    }

    public function verify($approve)
    {
        $id = intval($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        if (!$approve && $note === '') $this->back('index.php?route=plan&action=show&id=' . $id, 'Catatan revisi wajib diisi', 'error_msg');
        $this->plan->setStatus($id, $approve ? 'approved' : 'waiting_for_revision', $approve ? null : $note);
        $this->back('index.php?route=plan&action=list', $approve ? 'Perencanaan disetujui' : 'Permintaan revisi dikirim');
    }

    public function editor()
    {
        $list = $this->plan->jenisList();
        $jenis = in_array($_GET['jenis'] ?? '', $list, true) ? $_GET['jenis'] : $list[0];
        $tab = 'plan';
        $custom = $this->plan->getTemplate(($tab === 'lapor' ? 'lapor:' : '') . $jenis);
        return $this->render('admin/plan_editor', ['jenisList' => $list, 'jenis' => $jenis,
            'sections' => $custom ?: ($tab === 'lapor' ? Plan::defaultReportSpec() : Plan::defaultSpec($jenis)), 'isCustom' => (bool)$custom,
            'tab' => $tab,
            'csv' => $this->plan->getCsv($jenis) ?: ['cols' => ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'], 'rows' => []]]);
    }

    public function saveTemplate()
    {
        $jenis = trim($_POST['jenis'] ?? '');
        $tab = ($_POST['tab'] ?? '') === 'lapor' ? 'lapor' : 'plan';
        $key = ($tab === 'lapor' ? 'lapor:' : '') . $jenis;
        $url = 'index.php?route=plan&action=editor&tab=' . $tab . '&jenis=' . urlencode($jenis);
        if (!in_array($jenis, $this->plan->jenisList(), true)) $this->back($url, 'Jenis data tidak valid', 'error_msg');
        if (!empty($_POST['reset'])) {
            $this->plan->resetTemplate($key);
            $this->back($url, 'Isian dikembalikan ke bawaan');
        }
        $clean = [];
        foreach ((json_decode($_POST['sections'] ?? '[]', true) ?: []) as $s) {
            $qs = [];
            foreach (($s[1] ?? []) as $q) {
                $label = trim($q[0] ?? '');
                $type = in_array($q[1] ?? '', ['text', 'textarea', 'radio', 'checkbox', 'date', 'file'], true) ? $q[1] : 'text';
                if ($label === '') continue;
                $opts = in_array($type, ['radio', 'checkbox'], true) ? array_values(array_filter(array_map('trim', (array)($q[2] ?? [])), 'strlen')) : '';
                $qs[] = [$label, $type, $opts === [] ? ['Opsi 1'] : $opts];
            }
            if (trim($s[0] ?? '') !== '' && $qs) $clean[] = [trim($s[0]), $qs];
        }
        if (!$clean) $this->back($url, 'Minimal satu bagian berisi pertanyaan', 'error_msg');
        $this->plan->saveTemplate($key, $clean);
        $this->back($url, 'Isian perencanaan tersimpan');
    }

    public function saveCsv()
    {
        $jenis = trim($_POST['jenis'] ?? '');
        $url = 'index.php?route=plan&action=editor&tab=lapor&jenis=' . urlencode($jenis);
        if (!in_array($jenis, $this->plan->jenisList(), true)) $this->back($url, 'Jenis data tidak valid', 'error_msg');
        $cols = array_values(array_filter(array_map('trim', (array)($_POST['cols'] ?? [])), 'strlen'));
        if (!$cols) $this->back($url, 'Minimal satu kolom', 'error_msg');
        $rows = [];
        foreach ((json_decode($_POST['rows'] ?? '[]', true) ?: []) as $r) {
            $r = array_slice(array_pad(array_map('trim', array_map('strval', (array)$r)), count($cols), ''), 0, count($cols));
            if (implode('', $r) !== '') $rows[] = $r;
        }
        $this->plan->saveCsv($jenis, $cols, $rows);
        $this->back($url, 'Template CSV tersimpan');
    }

    // Unduh template CSV (pemisah ; agar langsung terbaca Excel Indonesia)
    public function downloadCsv()
    {
        $jenis = trim($_GET['jenis'] ?? '');
        $tpl = $this->plan->getCsv($jenis);
        $cols = $tpl['cols'] ?? array_filter(array_map('trim', explode(',', $_GET['cols'] ?? '')), 'strlen');
        if (!$cols) $cols = ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Template-' . preg_replace('/[^A-Za-z0-9]+/', '-', $jenis ?: 'Dataset') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_values($cols), ';');
        foreach (($tpl['rows'] ?? []) as $r) fputcsv($out, $r, ';');
        fclose($out);
        exit;
    }
}