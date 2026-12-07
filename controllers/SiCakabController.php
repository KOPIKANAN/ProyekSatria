<?php
class SiCakabController extends BaseController
{
    private $divisiBagianMap = [
        'sekretariat' => 'sekretariat',
        'inovasi'     => 'invensi',
        'litbang'     => 'litbangjirap',
    ];

    // Pemetaan kunci divisi -> label Bagian resmi (dipakai di judul/filter
    // laporan). Dipusatkan di sini (bukan cuma inline di
    // getBagianLabelForUser()) supaya SignatureController & halaman admin
    // tanda tangan bisa memakai label yang SAMA PERSIS ketika mengelola
    // tanda tangan koordinator per bagian - tanpa duplikasi string yang
    // gampang typo/berbeda dari sini.
    public static function divisiLabelMap()
    {
        return [
            'sekretariat' => 'Sekretariat',
            'inovasi'     => 'Invensi dan Inovasi',
            'litbang'     => 'Penelitian, Pengembangan, Pengkajian, Penerapan',
        ];
    }

    // Dulu SignatureController mengambil daftar tab Bagian dari
    // divisiLabelMap() di atas (array HARDCODE). Masalahnya: label Bagian
    // level-1 di dropdown ("Kelola Dropdown", lihat SicakabDropdownController::update())
    // BOLEH diubah bebas oleh admin - kalau itu terjadi, label yang dipakai
    // untuk tab & untuk MENYIMPAN koordinator_signers jadi beda dari label
    // yang sebenarnya tersimpan di laporan (r.bagian, diisi dari dropdown
    // yang sama). Akibatnya pencocokan koordinator_signers[bagian] di
    // buildEvaluasiTableHtml() selalu gagal & diam-diam jatuh ke tanda
    // tangan Pimpinan.
    // Fungsi ini menggantikannya: ambil label Bagian LANGSUNG dari tabel
    // dropdown yang sama yang dipakai laporan, supaya selalu sinkron -
    // termasuk kalau ada Bagian baru yang ditambahkan admin. "tsp"
    // (Tujuan, Sasaran, dan Program) dikecualikan karena itu khusus
    // Pimpinan, bukan koordinator Bagian.
    public static function koordinatorBagianLabels($pdo)
    {
        $items = (new SicakabDropdownItem($pdo))->children(null);
        $out = [];
        foreach ($items as $item) {
            if (($item['item_key'] ?? '') === 'tsp') continue;
            $out[] = $item['label'];
        }
        return $out;
    }

    private function sanitizeFileName($name)
    {
        return preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $name);
    }

    // URL relatif (mis. "uploads/sicakab/xxx.pdf") hanya bisa berfungsi di
    // HALAMAN WEB, karena browser meresolusinya terhadap URL halaman yang
    // sedang dibuka. PDF yang diunduh TIDAK punya "halaman saat ini" seperti
    // itu - begitu dibuka di Adobe Reader / disimpan / dibagikan ke orang
    // lain, link relatif jadi tidak bisa diklik. Makanya link dokumen yang
    // disertakan di PDF harus berupa URL ABSOLUT (dengan skema+host),
    // dibangun dari info request saat PDF di-generate.
    private function getAppBaseUrl()
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = defined('APP_BASE') ? APP_BASE : '';
        return $scheme . '://' . $host . $base;
    }

    private function isAdmin()
    {
        return strtolower(trim($_SESSION['user']['role'] ?? '')) === 'super_admin';
    }

    // Pimpinan adalah satu-satunya role yang boleh mengisi laporan/target
    // untuk Bagian "Tujuan, Sasaran, dan Program" (lihat getBagianForUser()
    // & getBagianLabelForUser()). Dicek dari role, BUKAN divisi, karena
    // akun pimpinan tidak punya nilai users.divisi (NULL).
    private function isPimpinan()
    {
        return strtolower(trim($_SESSION['user']['role'] ?? '')) === 'pimpinan';
    }

    // Selain super_admin, role "verifikator" dan "pimpinan" juga berhak melihat
    // seluruh laporan SI-CAKAB dan melakukan evaluasi/verifikasi terhadapnya.
    // Kewenangan admin lain (kelola target, kelola dropdown, tambah/hapus
    // laporan) tetap eksklusif untuk super_admin -> tetap pakai isAdmin().
    private function canEvaluasi()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        return in_array($role, ['super_admin', 'verifikator', 'pimpinan'], true);
    }

    // Kelola Target & Kelola Dropdown SI-CAKAB: super_admin dan pimpinan
    // sama-sama berwenang (lihat checkSicakabManage() di middleware/auth.php).
    // Kewenangan admin lain yang lebih sensitif (hapus laporan siapa pun)
    // tetap pakai isAdmin() -> eksklusif super_admin.
    private function canManageSicakab()
    {
        $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
        return in_array($role, ['super_admin', 'pimpinan'], true);
    }

    private function getUserDivisi()
    {
        return strtolower(trim($_SESSION['user']['divisi'] ?? ''));
    }

    private function getBagianLabelForUser()
    {
        // Pimpinan dikunci ke Bagian "Tujuan, Sasaran, dan Program" terlepas
        // dari divisi (yang memang NULL untuk akun pimpinan).
        if ($this->isPimpinan()) return 'Tujuan, Sasaran, dan Program';

        $divisi = $this->getUserDivisi();
        return self::divisiLabelMap()[$divisi] ?? '';
    }

    private function getBagianForUser()
    {
        if ($this->isAdmin()) return '';
        // Pimpinan dikunci ke item Bagian dengan item_key 'tsp' (Tujuan,
        // Sasaran, dan Program) - lihat komentar item_key di
        // database/update_sicakab_dropdown_items.sql.
        $bagianItemKey = $this->isPimpinan() ? 'tsp' : ($this->divisiBagianMap[$this->getUserDivisi()] ?? '');
        if ($bagianItemKey === '') return '';
        $model = new SicakabDropdownItem($this->pdo);
        $item = $model->findByKey($bagianItemKey, 1);
        return $item ? intval($item['id']) : '';
    }

    private function findBagianKeyByLabel($label, $tree)
    {
        $normalized = strtolower(trim($label));
        foreach ($tree as $id => $node) {
            if (strtolower(trim($node['label'])) === $normalized) return $id;
        }
        return null;
    }

    private function handleUpload($field)
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return '';
        if ($_FILES[$field]['size'] > MAX_UPLOAD_SIZE) return '';
        $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
        if (!in_array($ext, $allowed)) return '';
        $base = $this->sanitizeFileName(pathinfo($_FILES[$field]['name'], PATHINFO_FILENAME));
        $filename = $base . '_' . time() . '.' . $ext;
        $target = UPLOAD_SICAKAB_PATH . '/' . $filename;
        if (!move_uploaded_file($_FILES[$field]['tmp_name'], $target)) return '';
        return $filename;
    }

    // Menangani upload banyak file sekaligus dari satu input <input type="file" multiple>.
    // Mengembalikan array nama file yang berhasil disimpan (file yang gagal/ditolak dilewati saja).
    private function handleMultiUpload($field)
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'] ?? null)) return [];
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
        $saved = [];
        $count = count($_FILES[$field]['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            if (($_FILES[$field]['size'][$i] ?? 0) > MAX_UPLOAD_SIZE) continue;
            $originalName = $_FILES[$field]['name'][$i];
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) continue;
            $base = $this->sanitizeFileName(pathinfo($originalName, PATHINFO_FILENAME));
            $filename = $base . '_' . time() . '_' . $i . '.' . $ext;
            $target = UPLOAD_SICAKAB_PATH . '/' . $filename;
            if (move_uploaded_file($_FILES[$field]['tmp_name'][$i], $target)) {
                $saved[] = $filename;
            }
        }
        return $saved;
    }

    private function getReportById($id)
    {
        $stmt = $this->pdo->prepare('SELECT r.*, u.name AS user_name, u.email AS user_email, u.role AS user_role, u.divisi AS user_divisi FROM sicakab_reports r LEFT JOIN users u ON r.user_id = u.id WHERE r.id = ?');
        $stmt->execute([intval($id)]);
        return $stmt->fetch() ?: null;
    }

    // Dulu difilter ketat by r.user_id (literal pengunggah). Itu berarti
    // laporan yang diisikan admin atas nama suatu Bagian jadi tidak ikut
    // terhitung sebagai "laporan bagian saya" untuk produsen data Bagian
    // tsb. Difilter by bagian supaya konsisten dengan getReportForTarget()
    // dan reportBelongsToMyBagian() di bawah - kepemilikan laporan
    // ditentukan oleh Bagian-nya, bukan siapa yang literally mengisi.
    private function getReportsForBagian($bagianLabel)
    {
        if ($bagianLabel === '') return [];
        $stmt = $this->pdo->prepare('SELECT r.*, u.name AS user_name, u.divisi AS user_divisi FROM sicakab_reports r LEFT JOIN users u ON r.user_id = u.id WHERE r.bagian = ? ORDER BY r.id DESC');
        $stmt->execute([$bagianLabel]);
        return $stmt->fetchAll();
    }

    // Sebuah target hanya boleh diisi oleh Bagian yang cocok (lihat form()),
    // jadi satu target_id secara logis cuma punya satu laporan. Dicari
    // by target_id SAJA (bukan +user_id) supaya laporan yang diisikan admin
    // atas nama Bagian lain tetap terdeteksi "sudah diisi" oleh produsen
    // data Bagian tsb, bukan malah dianggap kosong / bisa dobel-isi.
    private function getReportForTarget($targetId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_reports WHERE target_id = ? LIMIT 1');
        $stmt->execute([intval($targetId)]);
        return $stmt->fetch() ?: null;
    }

    // Laporan dianggap "milik" user kalau dia literally penggungahnya ATAU
    // Bagian laporan itu cocok dengan Bagian user (mis. admin mengisikan
    // laporan atas nama Sekretariat -> tetap bisa dibuka/diedit oleh
    // produsen data Sekretariat, bukan cuma oleh admin).
    private function reportBelongsToMyBagian($report)
    {
        $myBagian = $this->getBagianLabelForUser();
        return $myBagian !== '' && trim((string)($report['bagian'] ?? '')) === $myBagian;
    }

    private function getAllReports()
    {
        $stmt = $this->pdo->query('SELECT r.*, u.name AS user_name, u.email AS user_email, u.role AS user_role, u.divisi AS user_divisi FROM sicakab_reports r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC');
        return $stmt->fetchAll();
    }

    private function getTriwulan($reportId, $tw)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_triwulan WHERE report_id = ? AND tw = ?');
        $stmt->execute([intval($reportId), intval($tw)]);
        return $stmt->fetch() ?: null;
    }

    private function getTriwulansForReport($reportId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_triwulan WHERE report_id = ? ORDER BY tw ASC');
        $stmt->execute([intval($reportId)]);
        return $stmt->fetchAll();
    }

    private function getExistingTriwulanNumbers($reportId)
    {
        $stmt = $this->pdo->prepare('SELECT tw FROM sicakab_triwulan WHERE report_id = ? ORDER BY tw ASC');
        $stmt->execute([intval($reportId)]);
        return array_column($stmt->fetchAll(), 'tw');
    }

    private function getTargetById($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_targets WHERE id = ?');
        $stmt->execute([intval($id)]);
        return $stmt->fetch() ?: null;
    }



    // Dipakai dashboard(): bangun daftar target (beserta progres laporan
    // triwulanan milik user) untuk satu label Bagian tertentu. Diekstrak
    // supaya bisa dipakai baik untuk user divisi biasa MAUPUN pimpinan
    // (Bagian "Tujuan, Sasaran, dan Program").
    private function buildMyTargetData($bagianLabel, $userId)
    {
        $targets = [];
        if ($bagianLabel !== '') {
            $stmt = $this->pdo->prepare('SELECT * FROM sicakab_targets WHERE bagian = ? ORDER BY tahun DESC, id DESC');
            $stmt->execute([$bagianLabel]);
            $targets = $stmt->fetchAll();
        }

        $targetData = [];
        foreach ($targets as $t) {
            $report = $this->getReportForTarget($t['id']);
            $totalRealisasi = 0;
            $triwulanStatus = null;
            if ($report) {
                $triwulans = $this->getTriwulansForReport($report['id']);
                foreach ($triwulans as $tw) {
                    $totalRealisasi += floatval($tw['realisasi'] ?? 0);
                }
                $triwulanStatus = !empty($triwulans) ? end($triwulans)['status'] : null;
                $report['existing_tws'] = array_column($triwulans, 'tw');
            }
            $targetDok = intval($t['target_dokumen'] ?? 0);
            $progress = ($targetDok > 0) ? round(($totalRealisasi / $targetDok) * 100) : 0;
            $progress = max(0, min(100, $progress));
            $targetData[] = array_merge($t, [
                'report' => $report,
                'total_realisasi' => $totalRealisasi,
                'progress' => $progress,
                'triwulan_status' => $triwulanStatus,
            ]);
        }
        return $targetData;
    }

    // Dipakai dashboard(): bangun daftar SELURUH laporan (semua Bagian, semua
    // pelapor) lengkap dengan data triwulannya, untuk ditampilkan sebagai
    // tabel "lihat-saja" mirip Dataset - semua orang (apapun rolenya) boleh
    // melihat isi setiap laporan, tapi tombol Update/Hapus di view tetap
    // hanya muncul untuk pemilik laporan/super_admin (dicek terpisah per baris
    // di views/sicakab/index.php, bukan di sini).
    private function buildAllReportsData()
    {
        $reports = $this->getAllReports();
        $reportData = [];
        foreach ($reports as $r) {
            $triwulans = $this->getTriwulansForReport($r['id']);
            $existingTws = array_column($triwulans, 'tw');
            $latestStatus = !empty($triwulans) ? end($triwulans)['status'] : null;
            $reportData[] = array_merge($r, [
                'triwulans'    => $triwulans,
                'existing_tws' => $existingTws,
                'latest_status' => $latestStatus,
            ]);
        }
        return $reportData;
    }

    public function dashboard()
    {
        checkLogin();
        $userId = intval($_SESSION['user']['id'] ?? 0);

        // Daftar SELURUH laporan (semua Bagian) selalu disiapkan untuk SEMUA
        // role, supaya siapa pun yang login bisa melihat isi tiap laporan
        // (mirip Dataset: terbuka untuk dilihat, tidak untuk diubah). Dulu ini
        // hanya disiapkan untuk role yang canEvaluasi(); role lain (produsen,
        // dsb.) hanya melihat laporan Bagian sendiri lewat $targetData di
        // bawah.
        $reportData = $this->buildAllReportsData();

        if ($this->canEvaluasi()) {
            // Selain bisa mengevaluasi semua laporan, pimpinan JUGA satu-satunya
            // role yang mengisi laporan untuk Bagian "Tujuan, Sasaran, dan
            // Program" sendiri. Dulu ini ditampilkan sebagai section terpisah
            // ("Target & Laporan Bagian Saya") di bawah tabel evaluasi, tapi itu
            // bikin tampilan pimpinan aneh (2 tabel "Tahun 2026" bertumpuk).
            // Sekarang digabung: target Bagian TSP milik pimpinan yang BELUM
            // punya laporan ditambahkan sebagai baris "semu" ke $reportData,
            // supaya nongol dalam tabel evaluasi yang sama, dikelompokkan per
            // Tahun > Bagian, persis seperti Bagian lain (Sekretariat, dst).
            // Target yang SUDAH punya laporan tidak perlu ditambahkan lagi di
            // sini karena laporannya sendiri sudah otomatis ikut lewat
            // getAllReports() di atas - jadi tidak dobel.
            if ($this->isPimpinan()) {
                $bagianLabel = $this->getBagianLabelForUser();
                $myTargets = $this->buildMyTargetData($bagianLabel, $userId);
                foreach ($myTargets as $t) {
                    if ($t['report']) continue;
                    $reportData[] = [
                        'id' => null,
                        'target_id' => $t['id'],
                        'tahun' => $t['tahun'],
                        'bagian' => $bagianLabel,
                        'sub_bagian' => null,
                        'program_kegiatan' => $t['program_kegiatan'] ?? '',
                        'user_id' => $userId,
                        'user_name' => $_SESSION['user']['name'] ?? '-',
                        'triwulans' => [],
                        'existing_tws' => [],
                        'latest_status' => null,
                        'updated_at' => null,
                        'created_at' => null,
                        // Penanda baris "target belum diisi" (belum ada laporan
                        // sungguhan) supaya view tahu harus render tombol "Isi
                        // Laporan", bukan Detail/Update/Hapus seperti laporan asli.
                        'is_target_only' => true,
                    ];
                }
            }

            return $this->render('sicakab/index', [
                'reports' => $reportData,
                // isAdmin: hapus laporan siapa pun - tetap eksklusif super_admin.
                'isAdmin' => $this->isAdmin(),
                // canManageSicakab: Kelola Dropdown, Kelola Target, dan Tambah Laporan
                // (bagian bebas termasuk "Tujuan, Sasaran, dan Program") - super_admin & pimpinan.
                'canManageSicakab' => $this->canManageSicakab(),
                // canEvaluasi: boleh melihat semua laporan & membuka menu Evaluasi SI-CAKAB.
                'canEvaluasi' => true,
            ]);
        }

        $bagianLabel = $this->getBagianLabelForUser();
        $targetData = $this->buildMyTargetData($bagianLabel, $userId);

        return $this->render('sicakab/index', [
            // Tabel "Semua Laporan" (lihat-saja, semua Bagian) - lihat catatan
            // di buildAllReportsData(). Tombol Update/Hapus tetap tersembunyi
            // untuk siapa pun selain pemilik laporan/super_admin.
            'reports' => $reportData,
            'targets' => $targetData,
            'isAdmin' => false,
            'canManageSicakab' => false,
            'canEvaluasi' => false,
            'userDivisi' => $this->getUserDivisi(),
        ]);
    }

    public function delete()
    {
        checkLogin();
        $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        $report = $this->getReportById($id);

        if (!$report) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }
        if (!$this->isAdmin() && intval($report['user_id']) !== intval($_SESSION['user']['id'] ?? 0) && !$this->reportBelongsToMyBagian($report)) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Anda tidak memiliki akses ke laporan ini.'));
            exit;
        }

        $triwulans = $this->getTriwulansForReport($id);
        foreach ($triwulans as $t) {
            foreach (['file_dokumen', 'tindak_lanjut_file'] as $f) {
                if (!empty($t[$f])) {
                    $path = UPLOAD_SICAKAB_PATH . '/' . $t[$f];
                    if (is_file($path)) @unlink($path);
                }
            }
        }

        // Hapus eksplisit baris sicakab_triwulan terkait laporan ini.
        // Ini tidak hanya mengandalkan ON DELETE CASCADE pada foreign key,
        // supaya penghapusan tetap sinkron walau constraint FK di database
        // belum/tidak terpasang dengan benar (mis. pada database lama).
        $this->pdo->prepare('DELETE FROM sicakab_triwulan WHERE report_id = ?')
            ->execute([$id]);

        $stmt = $this->pdo->prepare('DELETE FROM sicakab_reports WHERE id = ?');
        $stmt->execute([$id]);

        $from = trim($_POST['from'] ?? $_GET['from'] ?? '');
        if ($this->isAdmin() && $from === 'evaluasi') {
            header('Location: index.php?route=si-cakab-evaluasi&ok=1&ok_msg=' . urlencode('Laporan berhasil dihapus.'));
        } else {
            header('Location: index.php?route=si-cakab&ok=1&ok_msg=' . urlencode('Laporan berhasil dihapus.'));
        }
        exit;
    }

    public function form()
    {
        checkLogin();
        $id = intval($_GET['id'] ?? 0);
        $targetId = intval($_GET['target_id'] ?? 0);
        $report = null;
        $bagianKey = $this->getBagianForUser();
        $existingTriwulanMap = [];
        $targetData = null;

        if ($id > 0) {
            $report = $this->getReportById($id);
            if (!$report) {
                header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
                exit;
            }
            if (intval($report['user_id']) !== intval($_SESSION['user']['id'] ?? 0) && !$this->reportBelongsToMyBagian($report)) {
                header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Anda tidak memiliki akses ke laporan ini.'));
                exit;
            }
            $existingTriwulans = $this->getTriwulansForReport($id);
            foreach ($existingTriwulans as $et) {
                $existingTriwulanMap[intval($et['tw'])] = $et;
            }
            $bagianKeyFromReport = array_search($report['bagian'] ?? '', $this->divisiBagianMap);
            if ($bagianKeyFromReport !== false) {
                $bagianKey = $bagianKeyFromReport;
            }
            if (intval($report['target_id'] ?? 0) > 0) {
                $targetData = $this->getTargetById(intval($report['target_id']));
            }
        } elseif ($targetId > 0) {
            $targetData = $this->getTargetById($targetId);
            if (!$targetData) {
                header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Target tidak ditemukan.'));
                exit;
            }
            $existingReport = $this->getReportForTarget($targetId);
            if ($existingReport) {
                header('Location: index.php?route=si-cakab&action=edit&id=' . $existingReport['id']);
                exit;
            }
            // Target hanya boleh diisi oleh user yang Bagian-nya memang cocok
            // dengan Bagian target tsb (mis. pimpinan hanya boleh mengisi
            // target Bagian "Tujuan, Sasaran, dan Program"; user Sekretariat
            // hanya boleh mengisi target Bagian "Sekretariat"; super_admin
            // tidak mengisi laporan sama sekali lewat jalur target). Ini juga
            // mencegah akses langsung ke target_id milik Bagian lain lewat URL.
            $myBagianLabel = $this->getBagianLabelForUser();
            if ($myBagianLabel === '' || trim((string) ($targetData['bagian'] ?? '')) !== $myBagianLabel) {
                header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Anda tidak memiliki akses untuk mengisi laporan pada target ini.'));
                exit;
            }
            $bagianKeyFromTarget = array_search($targetData['bagian'] ?? '', $this->divisiBagianMap);
            if ($bagianKeyFromTarget !== false) {
                $bagianKey = $bagianKeyFromTarget;
            }
            if ($bagianKey === '') {
                $dropdownModel = new SicakabDropdownItem($this->pdo);
                $tempTree = $dropdownModel->buildTree();
                $foundKey = $this->findBagianKeyByLabel($targetData['bagian'] ?? '', $tempTree);
                if ($foundKey) $bagianKey = $foundKey;
            }
        }

        $dropdownModel = new SicakabDropdownItem($this->pdo);
        $tree = $dropdownModel->buildTree();
        $sicakabTreeJson = json_encode($tree, JSON_UNESCAPED_UNICODE);

        if ($id > 0 && $bagianKey === '') {
            $foundKey = $this->findBagianKeyByLabel($report['bagian'] ?? '', $tree);
            if ($foundKey) $bagianKey = $foundKey;
        }

        $satuanModel = new SicakabSatuan($this->pdo);
        $satuanOptions = $satuanModel->allActive();

        return $this->render('sicakab/form', [
            'report' => $report,
            'bagianKey' => $bagianKey,
            'isAdmin' => $this->isAdmin(),
            'existingTriwulanMap' => $existingTriwulanMap,
            'sicakabTreeJson' => $sicakabTreeJson,
            'targetData' => $targetData,
            'satuanOptions' => $satuanOptions,
        ]);
    }

    public function store()
    {
        checkLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab');
            exit;
        }

        $userId = intval($_SESSION['user']['id'] ?? 0);
        $reportId = intval($_POST['report_id'] ?? 0);
        $isUpdate = $reportId > 0;
        $targetId = intval($_POST['sicakabTargetId'] ?? 0);

        
        
        
        if (!$isUpdate && $targetId > 0) {
            $existingForTarget = $this->getReportForTarget($targetId);
            if ($existingForTarget) {
                $reportId = intval($existingForTarget['id']);
                $isUpdate = true;
            }
        }

        $bagian = trim($_POST['sicakabLv1_text'] ?? '');
        $subBagian = trim($_POST['sicakabLv2_text'] ?? '');
        $programKegiatan = trim($_POST['sicakabLv3_text'] ?? '');
        $indikator = trim($_POST['sicakabLv4_text'] ?? '');
        $tahun = intval($_POST['sicakabTahun'] ?? 0);
        $target = trim($_POST['sicakabTarget'] ?? '');
        $satuanModel = new SicakabSatuan($this->pdo);
        $satuanTarget = trim($_POST['sicakabSatuanTarget'] ?? 'dokumen');
        $satuanItem = $satuanModel->findActiveByKey($satuanTarget);
        if (!$satuanItem) {
            $satuanTarget = 'dokumen';
            $satuanItem = $satuanModel->findActiveByKey('dokumen');
        }
        if ($satuanItem && intval($satuanItem['is_percen']) === 1 && $target !== '' && floatval($target) > 100) {
            $target = '100';
        }

        // Bagian "Tujuan, Sasaran, dan Program" hanya boleh diisi oleh Pimpinan
        // ATAU super_admin (admin mengisi atas nama Pimpinan) - dicek di backend
        // (bukan cuma dikunci di UI/dropdown) supaya tidak bisa dilewati lewat
        // request manual dari role lain (Sekretariat, Litbang, dll).
        if ($bagian === 'Tujuan, Sasaran, dan Program' && !$this->isPimpinan() && !$this->isAdmin()) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Bagian "Tujuan, Sasaran, dan Program" hanya boleh diisi oleh Pimpinan.'));
            exit;
        }

        $checkedTws = $_POST['sicakabTriCheck'] ?? [];
        $realisasiValues = $_POST['sicakabRealisasi'] ?? [];
        $keteranganValues = $_POST['sicakabKeterangan'] ?? [];
        $faktorValues = $_POST['sicakabFaktor'] ?? [];
        $peluangValues = $_POST['sicakabPeluang'] ?? [];
        $linkDokumenValues = $_POST['sicakabLinkDokumen'] ?? [];
        $existingFileValues = $_POST['sicakabExistingFile'] ?? [];
        $useDokumenValues = $_POST['sicakabUseDokumen'] ?? [];

        if ($isUpdate) {
            $existing = $this->getReportById($reportId);
            if (!$existing || (intval($existing['user_id']) !== $userId && !$this->isAdmin() && !$this->reportBelongsToMyBagian($existing))) {
                header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
                exit;
            }
            $this->pdo->prepare('UPDATE sicakab_reports SET bagian = ?, sub_bagian = ?, program_kegiatan = ?, indikator_kinerja = ?, tahun = ?, target = ?, satuan_target = ? WHERE id = ?')
                ->execute([$bagian, $subBagian, $programKegiatan, $indikator, $tahun, $target, $satuanTarget, $reportId]);
        } else {
            $targetIdCol = $targetId > 0 ? $targetId : null;
            $stmt = $this->pdo->prepare('INSERT INTO sicakab_reports (user_id, target_id, bagian, sub_bagian, program_kegiatan, indikator_kinerja, tahun, target, satuan_target) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $targetIdCol, $bagian, $subBagian, $programKegiatan, $indikator, $tahun, $target, $satuanTarget]);
            $reportId = $this->pdo->lastInsertId();
        }

        $savedTws = [];
        foreach ($checkedTws as $tw) {
            $tw = intval($tw);
            if ($tw < 1 || $tw > 4) continue;
            $realisasi = floatval($realisasiValues[$tw] ?? 0);

            $keterangan = trim($keteranganValues[$tw] ?? '');
            $faktor = trim($faktorValues[$tw] ?? '');
            $peluang = trim($peluangValues[$tw] ?? '');
            $linkDokumen = trim($linkDokumenValues[$tw] ?? '');

            $existingFileDokumen = trim($existingFileValues[$tw] ?? '');
            $fileDokumen = $existingFileDokumen;
            if (!empty($useDokumenValues[$tw])) {
                $uploaded = $this->handleUpload('sicakabUploadDokumen' . $tw);
                if ($uploaded !== '') $fileDokumen = $uploaded;
            }

            $triwulanExisting = $this->getTriwulan($reportId, $tw);
            if ($triwulanExisting) {
                $this->pdo->prepare('UPDATE sicakab_triwulan SET realisasi = ?, capaian = ?, keterangan = ?, faktor_pendukung = ?, peluang_hambatan = ?, link_dokumen = ?, file_dokumen = ?, status = ? WHERE id = ?')
                    ->execute([$realisasi, $realisasi, $keterangan, $faktor, $peluang, $linkDokumen, $fileDokumen, 'menunggu_evaluasi', $triwulanExisting['id']]);
            } else {
                $this->pdo->prepare('INSERT INTO sicakab_triwulan (report_id, tw, realisasi, capaian, keterangan, faktor_pendukung, peluang_hambatan, link_dokumen, file_dokumen, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$reportId, $tw, $realisasi, $realisasi, $keterangan, $faktor, $peluang, $linkDokumen, $fileDokumen, 'menunggu_evaluasi']);
            }
            $savedTws[] = ['I','II','III','IV'][$tw - 1];
        }

        $twStr = implode(', ', $savedTws);
        if ($isUpdate) {
            header('Location: index.php?route=si-cakab&ok=1&ok_msg=' . urlencode('Triwulan ' . $twStr . ' berhasil diperbarui.'));
        } else {
            header('Location: index.php?route=si-cakab&ok=1&ok_msg=' . urlencode('Laporan Triwulan ' . $twStr . ' berhasil dikirim.'));
        }
        exit;
    }

    public function detail()
    {
        checkLogin();
        $id = intval($_GET['id'] ?? 0);
        $tw = intval($_GET['tw'] ?? 0);
        if ($tw < 1 || $tw > 4) $tw = 1;

        $report = $this->getReportById($id);
        if (!$report) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }

        $userId = intval($_SESSION['user']['id'] ?? 0);
        // Semua pengguna yang sudah login boleh MELIHAT detail laporan siapa
        // pun (mirip menu Dataset: terbuka untuk dilihat semua orang), tidak
        // dibatasi pemilik/Bagian/canEvaluasi lagi. Yang tetap dibatasi hanya
        // hak MENGUBAH (isi form tindak lanjut) - lihat $canEdit di bawah,
        // dan tetap divalidasi ulang di submitTindakLanjut() /
        // submitHasilTindakLanjut() supaya tidak bisa dilewati lewat request
        // manual.
        $canEvaluasi = $this->canEvaluasi();
        $isOwnerOrBagian = intval($report['user_id']) === $userId || $this->reportBelongsToMyBagian($report);
        $canEdit = $isOwnerOrBagian && !$canEvaluasi;

        $triwulan = $this->getTriwulan($id, $tw);
        $allTriwulans = $this->getTriwulansForReport($id);
        $existingTws = array_column($allTriwulans, 'tw');

        return $this->render('sicakab/detail', [
            'report' => $report,
            'triwulan' => $triwulan,
            'tw' => $tw,
            'existingTws' => $existingTws,
            'allTriwulans' => $allTriwulans,
            'isAdmin' => $canEvaluasi,
            // Dipakai di view untuk menampilkan form submit tindak lanjut HANYA
            // ke pemilik laporan/Bagian terkait; pengunjung lain melihat
            // laporan dalam mode lihat-saja (read-only), tanpa form ini sama
            // sekali.
            'canEdit' => $canEdit,
        ]);
    }

    // Mengekspor hasil laporan (data yang sudah tersimpan di database) menjadi PDF.
    // Tidak ada input manual: seluruh isi PDF diambil langsung dari data laporan & triwulan yang sudah ada.
    public function exportPdf()
    {
        checkLogin();
        $id = intval($_GET['id'] ?? 0);
        $report = $this->getReportById($id);
        if (!$report) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }

        // Unduh PDF bersifat lihat-saja (read-only), jadi dibuka untuk semua
        // pengguna yang sudah login - konsisten dengan detail() dan
        // exportYearlyPdf() yang juga tidak lagi dibatasi pemilik/Bagian.

        // Catatan: pengambilan data triwulan dilakukan di dalam
        // buildEvaluasiTableHtml() (per laporan), jadi tidak perlu diambil
        // dua kali di sini.
        $twParam = intval($_GET['tw'] ?? 0);
        $isSingleTw = ($twParam >= 1 && $twParam <= 4);

        $scopeLabel = 'Pelapor: ' . ($report['user_name'] ?? '-');
        $html = $this->buildEvaluasiTableHtml([$report], $report['tahun'] ?? date('Y'), $scopeLabel, $isSingleTw ? $twParam : null);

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
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            // Nomor halaman di footer setiap lembar (mis. "Halaman 1 dari 3").
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
            $canvas->page_text(720, 555, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0.45, 0.45, 0.45]);

            $filename = 'sicakab_laporan_' . $id . ($twParam ? '_tw' . $twParam : '') . '.pdf';
            $dompdf->stream($filename, ['Attachment' => true]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Gagal membuat PDF: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo $html;
            exit;
        }
    }

    // Menggabungkan seluruh laporan dalam satu tahun menjadi SATU file PDF
    // (rangkuman tahunan): halaman sampul berisi daftar isi, lalu tiap laporan
    // (rekap tabel evaluasi): satu tabel besar berisi seluruh laporan tahun
    // tsb, dikelompokkan per Bagian/Sub-Bagian, dirender oleh
    // buildEvaluasiTableHtml(). canEvaluasi (admin/verifikator/pimpinan) ->
    // seluruh laporan tahun tsb dari semua bagian. Produsen data -> hanya
    // laporan milik pengguna itu sendiri.
    public function exportYearlyPdf()
    {
        checkLogin();
        $tahun = intval($_GET['tahun'] ?? 0);
        if ($tahun < 1) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Tahun tidak valid.'));
            exit;
        }
        // Opsional: filter ke satu Bagian saja (dipakai tombol "Rangkuman PDF"
        // di header tiap kelompok Bagian pada halaman index, supaya tiap
        // divisi bisa mengunduh rangkuman laporannya sendiri saja). Kalau
        // parameter ini kosong, perilaku lama tetap jalan: seluruh Bagian.
        $bagianFilter = trim((string)($_GET['bagian'] ?? ''));

        // Semua user (apapun rolenya) mengunduh rangkuman PDF yang sama:
        // seluruh laporan tahun tsb dari semua bagian. Sebelumnya hanya
        // canEvaluasi (super_admin/verifikator/pimpinan) yang mendapat
        // seluruh laporan; role lain dibatasi ke bagiannya sendiri. Sesuai
        // permintaan, pembatasan itu dihapus agar semua user bisa mengunduh
        // seluruh laporan tanpa terkecuali.
        $source = $this->getAllReports();
        $reports = array_values(array_filter($source, function ($r) use ($tahun, $bagianFilter) {
            if (intval($r['tahun'] ?? 0) !== $tahun) return false;
            if ($bagianFilter !== '' && trim((string)($r['bagian'] ?? '')) !== $bagianFilter) return false;
            return true;
        }));

        if (empty($reports)) {
            $msg = $bagianFilter !== ''
                ? 'Tidak ada laporan Bagian "' . $bagianFilter . '" pada tahun ' . $tahun . ' untuk diunduh.'
                : 'Tidak ada laporan pada tahun ' . $tahun . ' untuk diunduh.';
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode($msg));
            exit;
        }

        // Urutkan supaya baris Bagian & Sub-Bagian yang sama saling
        // bersebelahan (dibutuhkan agar rowspan di buildEvaluasiTableHtml
        // bisa menggabungkannya dengan benar), lalu Program Kerja.
        usort($reports, function ($a, $b) {
            return [$a['bagian'] ?? '', $a['sub_bagian'] ?? '', $a['program_kegiatan'] ?? '']
                <=> [$b['bagian'] ?? '', $b['sub_bagian'] ?? '', $b['program_kegiatan'] ?? ''];
        });

        $scopeLabel = $bagianFilter !== '' ? $bagianFilter : 'Seluruh Bagian';
        $html = $this->buildEvaluasiTableHtml($reports, $tahun, $scopeLabel);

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
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
            $canvas->page_text(720, 555, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0.45, 0.45, 0.45]);

            $filename = 'sicakab_rangkuman_' . $tahun
                . ($bagianFilter !== '' ? '_' . $this->sanitizeFileName($bagianFilter) : '')
                . '.pdf';
            $dompdf->stream($filename, ['Attachment' => true]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:Arial">Gagal membuat PDF: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo $html;
            exit;
        }
    }

    // Menyusun HTML laporan bergaya dokumen resmi: kop judul, tabel identitas
    // bergaris, kotak ringkasan target/realisasi/progress, lalu rincian tiap
    // triwulan (realisasi, narasi, dokumen, evaluasi, tindak lanjut) dalam kotak
    // berlabel. Dirender Dompdf menjadi PDF.
    //
    // Skala ukuran huruf dokumen (agar mudah dibaca, mirip dokumen resmi):
    //   - Judul dokumen   : 19px bold  (mis. "LAPORAN KINERJA")
    //   - Sub judul       : 17px bold  (judul seksi & kotak triwulan)
    //   - Sub-sub judul   : 14-15px bold (label field & judul kelompok isian)
    //   - Isi / body teks : 13px       (paragraf, tabel identitas, nilai field)
    // Kop surat resmi (logo + nama instansi) diikuti judul dokumen di bawah garis.
    // Dipakai untuk laporan per-triwulan maupun halaman sampul rangkuman tahunan,
    // supaya kedua jenis dokumen memakai kop yang sama persis.
    private function buildKopHtml($judul, $subjudul = '')
    {
        $esc = function ($v) {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };
        $logoPath = __DIR__ . '/../assets/img/logo_jatim.jpg';
        $logoDataUri = '';
        if (is_file($logoPath)) {
            $logoDataUri = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
        }
        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:4px;">';
        $html .= '<tr>';
        $html .= '<td width="90" style="vertical-align:middle; padding:6px 16px 6px 6px;">';
        if ($logoDataUri) {
            $html .= '<img src="' . $logoDataUri . '" style="width:65px; height:auto;">';
        }
        $html .= '</td>';
        $html .= '<td style="vertical-align:middle; text-align:center; padding:6px 0;">';
        $html .= '<div style="font-size:18px; letter-spacing:.3px;">PEMERINTAH PROVINSI JAWA TIMUR</div>';
        $html .= '<div style="font-size:21px; font-weight:bold; letter-spacing:.3px;">BADAN RISET DAN INOVASI DAERAH</div>';
        $html .= '<div style="font-size:13px; color:#333; margin-top:2px;">Jl. Gayung Kebonsari No.56 &nbsp; Surabaya, Jawa Timur 60235</div>';
        $html .= '<div style="font-size:13px; color:#333;">Telp.(031) 8290738 Pos-el brida@jatimprov.go.id</div>';
        $html .= '</td>';
        $html .= '<td width="90"></td>';
        $html .= '</tr>';
        $html .= '</table>';
        $html .= '<div style="border-bottom:3px solid #000; margin-top:10px;"></div>';

        $html .= '<div style="text-align:center; margin:22px 0 6px;">';
        $html .= '<div style="font-size:19px; font-weight:bold; letter-spacing:.3px;">' . $esc($judul) . '</div>';
        if ($subjudul !== '') {
            $html .= '<div style="font-size:13px; color:#444; margin-top:4px;">' . $esc($subjudul) . '</div>';
        }
        $html .= '</div>';
        return $html;
    }

    // ------------------------------------------------------------------
    // PDF EVALUASI - format TABEL REKAP + tanda tangan (BUKAN dokumen
    // resmi seperti sebelumnya). Satu tabel besar: kolom identitas
    // (Bagian, Sub-Bagian, Program Kerja, Indikator Kinerja) diikuti
    // kolom berulang per triwulan (Target Dokumen Triwulan, Realisasi
    // Triwulan, Progress, Keterangan, Faktor Pendukung, Permasalahan).
    // Mengikuti sketsa di rancangan_tabel.txt:
    //   - Kolom "Bagian" digabung (rowspan) untuk seluruh baris milik
    //     bagian yang sama.
    //   - Kolom "Sub-Bagian" digabung (rowspan) HANYA bila nilainya
    //     berisi (bukan "-") dan sama pada baris-baris berurutan dalam
    //     bagian yang sama; kalau kosong ("-") tiap baris berdiri sendiri.
    //   - Kolom triwulan yang ditampilkan menyesuaikan data (Triwulan 1
    //     s.d. triwulan terbesar yang ada datanya), kecuali $onlyTw diisi
    //     (mode cetak satu triwulan saja dari exportPdf()).
    //   - Font dasar 9px supaya banyak kolom tetap muat, kertas landscape.
    //
    // CATATAN (perlu ditinjau saat evaluasi): skema saat ini hanya
    // menyimpan SATU target per laporan per tahun (kolom sicakab_reports.
    // target), belum ada target per-triwulan. Sehingga nilai "Target
    // Dokumen Triwulan" untuk sementara memakai nilai target tahunan yang
    // sama pada tiap kolom triwulan. Jika nantinya ada target per-triwulan
    // di skema DB, tinggal ganti sumber $targetVal di bawah.
    private function buildEvaluasiTableHtml($reports, $tahun, $scopeLabel, $onlyTw = null)
    {
        $esc = function ($v) {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };
        $satuanModelPdf = new SicakabSatuan($this->pdo);

        // -- Lampirkan data triwulan (per nomor tw) ke tiap laporan & cari
        //    triwulan terbesar yang punya data, untuk menentukan jumlah
        //    kolom triwulan yang "menyesuaikan". --
        $maxTw = 1;
        foreach ($reports as &$r) {
            $twRows = $this->getTriwulansForReport($r['id']);
            $byTw = [];
            foreach ($twRows as $t) {
                $twNum = intval($t['tw']);
                $byTw[$twNum] = $t;
                if ($twNum > $maxTw) $maxTw = $twNum;
            }
            $r['_tw'] = $byTw;
        }
        unset($r);
        $maxTw = max(1, min(4, $maxTw));
        $twList = ($onlyTw !== null && $onlyTw >= 1 && $onlyTw <= 4) ? [intval($onlyTw)] : range(1, $maxTw);

        // -- Judul dokumen (header/kop surat dihilangkan sepenuhnya sesuai
        //    permintaan; hanya judul evaluasi + periode triwulan yang tampil). --
        // Daftar nomor triwulan sebagai angka saja (bukan "Triwulan 1, ..."),
        // dengan kata "dan" sebelum angka terakhir jika triwulan lebih dari 1
        // (mis. "1, 2, 3, dan 4" atau "1 dan 2"), sesuai format judul baru.
        $twNumbers = array_values($twList);
        if (count($twNumbers) === 1) {
            $twLabelForTitle = (string) $twNumbers[0];
        } elseif (count($twNumbers) === 2) {
            $twLabelForTitle = implode(' dan ', $twNumbers);
        } else {
            $last = array_pop($twNumbers);
            $twLabelForTitle = implode(', ', $twNumbers) . ', dan ' . $last;
        }
        // Judul dicetak 3 baris terpisah (baris 1: nama evaluasi, baris 2:
        // nama instansi, baris 3: periode triwulan + tahun) sesuai susunan
        // yang diminta. Tiap baris di-escape sendiri sebelum digabung
        // dengan <br> supaya baris barunya tidak ikut ter-escape jadi teks.
        $judulBaris1 = 'EVALUASI HASIL RENCANA KERJA';
        $judulBaris2 = 'BADAN RISET & INOVASI DAERAH JAWA TIMUR';
        $judulBaris3 = 'PERIODE TRIWULAN ' . $twLabelForTitle . ' ' . intval($tahun);
        $judulUtama = $esc($judulBaris1) . '<br>' . $esc($judulBaris2) . '<br>' . $esc($judulBaris3);

        // @page mengatur margin kertas & memastikan dompdf memecah halaman
        // dengan benar (mencegah tabel panjang overflow ke bawah alih-alih
        // berpindah ke halaman berikutnya).
        //
        // CATATAN PENTING - riwayat percobaan (jangan diulang lagi):
        // 1) "page-break-inside: avoid" pada <tr> pernah dicoba, tapi kalau
        //    ada sel narasi yang sangat panjang (lebih tinggi dari 1
        //    halaman), Dompdf mendorong baris itu berulang-ulang ke halaman
        //    berikutnya karena tidak pernah "muat" utuh -> muncul halaman
        //    kosong. SUDAH DIHAPUS.
        // 2) Kombinasi "table-layout:fixed" + <colgroup> + <thead
        //    display:table-header-group> adalah bug dikenal di Dompdf 3.x:
        //    Dompdf salah menghitung tinggi thead pada layout "fixed",
        //    sehingga thead dan tbody malah terpisah ke halaman yang
        //    berbeda (persis gejala: halaman 1 cuma header, halaman 2
        //    kosong, baru halaman 3 isi tabel + header muncul lagi).
        //    SUDAH DIHAPUS "table-layout:fixed"; lebar kolom sekarang
        //    ditentukan lewat <col> TANPA layout fixed (Dompdf memakai
        //    algoritma "auto" yang lebih stabil untuk kasus thead-repeat).
        $html = '<style>';
        // @page margin: top right bottom left. Margin kiri dibuat lebih
        // besar (60px) daripada margin kanan (24px) untuk menyediakan
        // ruang penjilidan/binding di sisi kiri dokumen.
        $html .= '@page { margin: 70px 24px 60px 60px; }';
        $html .= 'body { font-family: Arial, Helvetica, sans-serif; }';
        // thead berulang otomatis di tiap halaman baru oleh dompdf.
        $html .= 'table.evaluasi-table thead { display: table-header-group; }';
        $html .= 'table.evaluasi-table tbody { display: table-row-group; }';
        $html .= 'table.evaluasi-table td { word-wrap: break-word; overflow-wrap: anywhere; }';
        $html .= '</style>';

        $html .= '<div style="font-family: Arial, Helvetica, sans-serif; font-size:9px; color:#111;">';
        $html .= '<div style="text-align:center; font-size:13px; font-weight:bold; line-height:1.5; margin:0 0 12px;">' . $judulUtama . '</div>';
        $html .= '<div style="text-align:right; font-size:8px; color:#777; margin:0 0 8px;">' . $esc($scopeLabel) . ' &middot; Dicetak ' . date('d-m-Y H:i') . '</div>';

        // -- Header tabel (2 baris: baris atas judul kolom + grup "Realisasi",
        //    baris bawah sub-kolom TW1..TWn di bawah grup Realisasi). --
        // Struktur baru (sesuai rancangan): Target HANYA 1 kolom (bukan
        // diulang per-triwulan), Realisasi dipecah jadi sub-kolom per
        // triwulan (angka saja, sempit), dan Keterangan/Faktor
        // Pendukung/Penghambat masing-masing HANYA 1 kolom yang diisi dari
        // data TRIWULAN TERAKHIR yang tersedia (bukan diulang per-triwulan).
        // TIDAK memakai table-layout:fixed (lihat catatan di atas) -
        // lebar kolom tetap diatur lewat <col style="width:...">, Dompdf
        // memakai itu sebagai patokan lebar meski layout-nya "auto".
        //
        // CATATAN soal proporsi lebar kolom narasi (Keterangan/Faktor
        // Pendukung/Penghambat): sel-sel ini sering diisi teks panjang.
        // Dengan layout "auto", Dompdf cenderung "menarik" ruang ekstra
        // untuk sel berteks panjang meski <col> sudah diberi width - akibat
        // kolom lain (terutama Bagian/Sub-Bagian) jadi terlalu sempit
        // sampai 1 huruf per baris. Untuk memaksa proporsi tetap dihormati,
        // width yang sama JUGA dipasang langsung pada <td> baris pertama
        // tiap kolom (bukan cuma di <col>), karena Dompdf lebih konsisten
        // menghormati width pada <td> saat auto-layout. Lebar kolom
        // Keterangan/Faktor Pendukung/Penghambat masing-masing 9% (fokus
        // perbaikannya BUKAN sekadar mengecilkan angka width, tapi memaksa
        // Dompdf benar-benar menghormatinya lewat width eksplisit di <td>);
        // sisa ruang yang sebelumnya "dicuri" oleh 3 kolom ini dialihkan ke
        // kolom Bagian/Sub-Bagian/Program/Indikator/Target yang sebelumnya
        // jadi terlalu sempit (sampai 1 huruf per baris).
        // Kolom "Sub-Bagian" dihapus (hanya relevan untuk Sekretariat,
        // sementara bagian lain tidak punya sub-bagian) supaya struktur
        // tabel sama untuk semua bagian. Lebar 9% yang sebelumnya dipakai
        // kolom itu dialihkan ke kolom Program/Kegiatan/Sub-Kegiatan,
        // karena labelnya kini lebih panjang.
        $jumlahKolomTw = count($twList);
        $lebarBagian = 9; $lebarProgram = 20; $lebarIndikator = 11; $lebarTarget = 7;
        $lebarRealisasiTotal = 18; $lebarRealisasiSatuan = round($lebarRealisasiTotal / $jumlahKolomTw, 2);
        $lebarNarasi = round((100 - $lebarBagian - $lebarProgram - $lebarIndikator - $lebarTarget - $lebarRealisasiTotal) / 3, 2); // Keterangan / Faktor Pendukung / Penghambat, masing-masing

        $html .= '<table class="evaluasi-table" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; font-size:9px;">';
        $html .= '<colgroup>';
        $html .= '<col style="width:' . $lebarBagian . '%">';
        $html .= '<col style="width:' . $lebarProgram . '%">';
        $html .= '<col style="width:' . $lebarIndikator . '%">';
        $html .= '<col style="width:' . $lebarTarget . '%">';
        for ($i = 0; $i < $jumlahKolomTw; $i++) {
            $html .= '<col style="width:' . $lebarRealisasiSatuan . '%">';
        }
        $html .= '<col style="width:' . $lebarNarasi . '%">';
        $html .= '<col style="width:' . $lebarNarasi . '%">';
        $html .= '<col style="width:' . $lebarNarasi . '%">';
        $html .= '</colgroup>';

        $th = function ($label, $rowspan = 1, $colspan = 1, $width = null) use ($esc) {
            $rs = $rowspan > 1 ? ' rowspan="' . $rowspan . '"' : '';
            $cs = $colspan > 1 ? ' colspan="' . $colspan . '"' : '';
            $w = $width !== null ? ' width="' . $width . '%"' : '';
            return '<td' . $rs . $cs . $w . ' style="border:1px solid #333; background:#e0e0e0; padding:3px 2px; font-weight:bold; text-align:center; vertical-align:middle;">' . $esc($label) . '</td>';
        };

        $html .= '<thead><tr>';
        $html .= $th('Bagian', 2, 1, $lebarBagian) . $th('Program / Kegiatan / Sub-Kegiatan', 2, 1, $lebarProgram) . $th('Indikator Kinerja', 2, 1, $lebarIndikator) . $th('Target', 2, 1, $lebarTarget);
        $html .= $th('Realisasi', 1, $jumlahKolomTw, $lebarRealisasiTotal);
        $html .= $th('Keterangan', 2, 1, $lebarNarasi) . $th('Faktor Pendukung', 2, 1, $lebarNarasi) . $th('Penghambat', 2, 1, $lebarNarasi);
        $html .= '</tr><tr>';
        foreach ($twList as $tw) {
            $html .= $th('TW ' . $tw, 1, 1, $lebarRealisasiSatuan);
        }
        $html .= '</tr></thead><tbody>';

        // -- Hitung rowspan Bagian (mengasumsikan $reports sudah terurut
        //    sehingga baris dengan Bagian yang sama saling bersebelahan). --
        $n = count($reports);
        $bagianSpan = array_fill(0, $n, 1);
        $bagianSkip = array_fill(0, $n, false);
        for ($i = 0; $i < $n; $i++) {
            if ($bagianSkip[$i]) continue;
            $bagianVal = trim((string) ($reports[$i]['bagian'] ?? ''));
            $span = 1;
            for ($j = $i + 1; $j < $n && trim((string) ($reports[$j]['bagian'] ?? '')) === $bagianVal; $j++) {
                $bagianSkip[$j] = true;
                $span++;
            }
            $bagianSpan[$i] = $span;
        }

        // -- Baris data --
        // Parameter $width (opsional, hanya dipasang di baris data PERTAMA)
        // memaksa Dompdf menghormati lebar kolom yang sama seperti di
        // <colgroup>, karena auto-layout Dompdf kadang mengabaikan <col>
        // murni saat ada sel berteks panjang di kolom lain.
        $tdSpan = function ($val, $rowspan, $width = null) use ($esc) {
            $w = $width !== null ? ' width="' . $width . '%"' : '';
            return '<td rowspan="' . $rowspan . '"' . $w . ' style="border:1px solid #666; padding:3px 3px; text-align:left; vertical-align:top; word-wrap:break-word; overflow-wrap:anywhere;">' . nl2br($esc($val)) . '</td>';
        };
        $td = function ($val, $align = 'left', $width = null) use ($esc) {
            $w = $width !== null ? ' width="' . $width . '%"' : '';
            return '<td' . $w . ' style="border:1px solid #666; padding:3px 3px; text-align:' . $align . '; vertical-align:top; word-wrap:break-word; overflow-wrap:anywhere;">' . nl2br($esc($val)) . '</td>';
        };
        // Sama seperti $td, tapi TIDAK meng-escape isinya - dipakai khusus
        // saat sel butuh menyisipkan HTML asli (mis. tag <a> link dokumen).
        // Bagian teks bebas pengguna di dalamnya tetap harus di-escape
        // manual oleh pemanggil SEBELUM digabung ke $htmlContent.
        $tdRaw = function ($htmlContent, $align = 'left', $width = null) {
            $w = $width !== null ? ' width="' . $width . '%"' : '';
            return '<td' . $w . ' style="border:1px solid #666; padding:3px 3px; text-align:' . $align . '; vertical-align:top; word-wrap:break-word; overflow-wrap:anywhere;">' . $htmlContent . '</td>';
        };

        for ($i = 0; $i < $n; $i++) {
            $r = $reports[$i];
            $wRow = ($i === 0); // hanya baris pertama yang membawa atribut width
            $html .= '<tr>';
            if (!$bagianSkip[$i]) {
                $html .= $tdSpan($r['bagian'] ?? '-', $bagianSpan[$i], $wRow ? $lebarBagian : null);
            }
            $html .= $td($r['program_kegiatan'] ?? '-', 'left', $wRow ? $lebarProgram : null);
            $html .= $td($r['indikator_kinerja'] ?? '-', 'left', $wRow ? $lebarIndikator : null);

            // Lihat catatan di atas fungsi ini soal target per-triwulan.
            // Satuan target (persen/dokumen) disertakan di belakang nilai
            // supaya pembaca PDF tahu apakah angka target berarti "%"
            // (persen capaian) atau jumlah dokumen.
            $targetVal = $r['target'] ?? '';
            if ($targetVal !== '') {
                $satuanItemPdf = $satuanModelPdf->findByKey($r['satuan_target'] ?? 'dokumen');
                $targetDisplay = $targetVal . $satuanModelPdf->displaySuffix($satuanItemPdf);
            } else {
                $targetDisplay = '-';
            }
            $html .= $td($targetDisplay, 'left', $wRow ? $lebarTarget : null);

            // -- Realisasi: satu sub-kolom angka per triwulan yang dicetak.
            //    Kalau triwulan itu punya dokumen pendukung (file diupload
            //    dan/atau link eksternal), sertakan link-nya di bawah angka
            //    supaya pembaca PDF bisa langsung membuka dokumen tsb.
            //    Link file upload dibangun sebagai URL ABSOLUT (lihat
            //    catatan di getAppBaseUrl()) karena PDF yang sudah diunduh
            //    tidak punya "halaman saat ini" untuk meresolusi URL relatif. --
            $appBaseUrl = $this->getAppBaseUrl();
            foreach ($twList as $tw) {
                $t = $r['_tw'][$tw] ?? null;
                $realisasi = ($t !== null && $t['realisasi'] !== null && $t['realisasi'] !== '') ? $t['realisasi'] : '';
                $cellHtml = $esc($realisasi !== '' ? $realisasi : '-');

                $fileDok = trim((string) ($t['file_dokumen'] ?? ''));
                $linkDok = trim((string) ($t['link_dokumen'] ?? ''));
                $docLinks = [];
                if ($fileDok !== '') {
                    $fileUrl = $appBaseUrl . '/uploads/sicakab/' . rawurlencode($fileDok);
                    $docLinks[] = '<a href="' . $esc($fileUrl) . '" style="color:#0d6efd; text-decoration:underline;">Download File</a>';
                }
                if ($linkDok !== '') {
                    $docLinks[] = '<a href="' . $esc($linkDok) . '" style="color:#0d6efd; text-decoration:underline;">Lihat Dokumen</a>';
                }
                if (!empty($docLinks)) {
                    $cellHtml .= '<div style="font-size:8px; margin-top:2px;">' . implode('<br>', $docLinks) . '</div>';
                }

                $html .= $tdRaw($cellHtml, 'left', $wRow ? $lebarRealisasiSatuan : null);
            }

            // -- Keterangan/Faktor Pendukung/Penghambat: HANYA diambil dari
            //    triwulan TERAKHIR yang datanya tersedia di antara triwulan
            //    yang sedang dicetak (mis. kalau baru terisi s.d. TW 2, maka
            //    dipakai data TW 2), bukan digabung/diulang per triwulan. --
            $twTerakhirTerisi = null;
            foreach (array_reverse($twList) as $tw) {
                if (isset($r['_tw'][$tw])) {
                    $twTerakhirTerisi = $r['_tw'][$tw];
                    break;
                }
            }
            $html .= $td($twTerakhirTerisi['keterangan'] ?? '-', 'left', $wRow ? $lebarNarasi : null);
            $html .= $td($twTerakhirTerisi['faktor_pendukung'] ?? '-', 'left', $wRow ? $lebarNarasi : null);
            $html .= $td($twTerakhirTerisi['peluang_hambatan'] ?? '-', 'left', $wRow ? $lebarNarasi : null);

            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        // -- Tanda tangan, posisi kotak tetap di sisi KANAN halaman --
        // Ukuran font ditulis eksplisit (12px, bukan mewarisi 9px milik
        // tabel) supaya tanda tangan tetap berukuran normal/terbaca,
        // tidak ikut mengecil seperti isi tabel.
        //
        // ATURAN PENANDATANGAN (sesuai permintaan):
        //   - Kalau PDF yang dicetak hanya berisi laporan dari SATU Bagian/
        //     divisi saja (mis. cetak 1 laporan lewat exportPdf(), atau
        //     "Rangkuman PDF" yang difilter ke satu Bagian lewat
        //     exportYearlyPdf($bagian=...)) -> penandatangan adalah
        //     KOORDINATOR bagian/divisi tsb (diatur per-bagian di halaman
        //     admin > Tanda Tangan). Kalau koordinator Bagian tsb BELUM
        //     diisi, blok tanda tangan dibiarkan KOSONG (tidak dirender
        //     sama sekali) - TIDAK jatuh ke tanda tangan Pimpinan, supaya
        //     PDF tidak salah menyiratkan Pimpinan yang menandatangani
        //     laporan Bagian yang sebenarnya belum ada koordinatornya.
        //   - Kalau PDF gabungan SELURUH Bagian (Rangkuman PDF tanpa
        //     filter bagian, atau berisi >1 Bagian sekaligus) -> penandatangan
        //     tetap PIMPINAN seperti semula.
        // Deteksi dilakukan otomatis dari isi $reports (bukan dari parameter
        // terpisah) supaya kedua pemanggil (exportPdf & exportYearlyPdf)
        // tidak perlu diubah.
        $setting = new Setting($this->pdo);

        $bagianHadir = [];
        foreach ($reports as $r) {
            $b = trim((string) ($r['bagian'] ?? ''));
            if ($b !== '') $bagianHadir[$b] = true;
        }
        $bagianHadir = array_keys($bagianHadir);

        $pimpinanSigners = [];
        if (count($bagianHadir) === 1) {
            // Satu bagian saja -> HARUS pakai koordinator bagian tsb, atau
            // kosong sama sekali kalau belum diisi. TIDAK ikut fallback ke
            // Pimpinan di bawah (lihat komentar ATURAN PENANDATANGAN di atas).
            $koordinatorAll = $setting->get('koordinator_signers', []);
            if (!is_array($koordinatorAll)) $koordinatorAll = [];
            $koordinatorBagian = $koordinatorAll[$bagianHadir[0]] ?? [];
            if (!is_array($koordinatorBagian)) $koordinatorBagian = [];
            $koordinatorBagian = array_values(array_filter($koordinatorBagian, function ($s) {
                return trim((string) ($s['nama'] ?? '')) !== '';
            }));
            $pimpinanSigners = $koordinatorBagian;
        } else {
            // Mode gabungan (0 atau >1 Bagian berbeda dalam satu PDF) -> tanda tangan pimpinan.
            $pimpinanSigners = $setting->get('pimpinan_signers', null);
            if (!is_array($pimpinanSigners) || empty($pimpinanSigners)) {
                $legacyNama = trim((string) $setting->get('pimpinan_nama', ''));
                $pimpinanSigners = $legacyNama !== '' ? [[
                    'nama'    => $legacyNama,
                    'jabatan' => (string) $setting->get('pimpinan_jabatan', 'Plt. Kepala Badan Riset & Inovasi Daerah'),
                    'nip'     => (string) $setting->get('pimpinan_nip', ''),
                ]] : [];
            }
            $pimpinanSigners = array_values(array_filter($pimpinanSigners, function ($s) {
                return trim((string) ($s['nama'] ?? '')) !== '';
            }));
        }

        if (!empty($pimpinanSigners)) {
            // Sinkron dengan pratinjau di halaman admin (views/admin/signature.php):
            // grid 2 kolom per baris. Kalau jumlah penandatangan ganjil (mis. 3),
            // sisa terakhir ditaruh di bawah dan di-center.
            $bulanIndo = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
            $tempatTanggal = 'Surabaya, ' . date('d') . ' ' . $bulanIndo[intval(date('n'))] . ' ' . date('Y');

            // Nama+gelar (dan jabatan) bisa sangat panjang, sementara lebar
            // kolom tanda tangan tetap (35% utk 1 orang, 50% utk 2+ per
            // baris). SEBELUMNYA font Nama & Jabatan diperkecil bertahap
            // sesuai panjang teks (fitFontSize()) supaya tetap muat satu
            // baris - tapi efeknya baris Nama/Jabatan jadi terlihat lebih
            // kecil dari baris NIP (yang selalu tetap 12px, ikut ukuran
            // default $htmlTT), sehingga blok tanda tangan terlihat tidak
            // seragam. Sesuai permintaan, Nama & Jabatan SEKARANG memakai
            // ukuran tetap yang sama seperti NIP (12px) - white-space:nowrap
            // + overflow:hidden tetap dipertahankan sebagai jaring pengaman
            // terakhir kalau nama/jabatan benar-benar ekstrem panjangnya
            // (dipotong rapi, bukan menimpa kolom sebelah), bukan lagi lewat
            // mengecilkan font.
            $signerLineStyle = 'font-size:12px; white-space:nowrap; overflow:hidden;';

            $renderSignerBlock = function ($s) use ($esc, $signerLineStyle) {
                $block = '';
                $label = trim((string) ($s['label'] ?? ''));
                if ($label !== '') {
                    $block .= '<div>' . $esc($label) . '</div>';
                }
                $block .= '<div style="height:80px;"></div>';
                // Nama & jabatan memakai ukuran yang SAMA PERSIS dengan NIP
                // (12px) supaya seluruh blok tanda tangan terlihat seragam.
                $block .= '<div style="font-weight:bold; text-decoration:underline; ' . $signerLineStyle . '">' . $esc($s['nama']) . '</div>';
                $block .= '<div style="' . $signerLineStyle . '">' . $esc($s['jabatan']) . '</div>';
                if (trim((string) $s['nip']) !== '') {
                    $block .= '<div>NIP. ' . $esc($s['nip']) . '</div>';
                }
                return $block;
            };

            $n = count($pimpinanSigners);
            $htmlTT = '<div style="margin-top:24px; font-size:12px; page-break-inside:avoid;">';

            // Aturan perataan teks tanda tangan (sesuai permintaan terbaru):
            //  - 1-2 penandatangan -> rata KIRI. Posisi KOTAK tanda tangan
            //    tetap di sisi KANAN halaman seperti semula (kolom kosong di
            //    kiri, isi di kolom kanan) -- yang berubah cuma perataan
            //    teks DI DALAM kolom itu, dari kanan/tengah jadi kiri.
            //  - 3+ penandatangan -> rata TENGAH, supaya grid banyak nama
            //    (2 kolom per baris) tetap simetris & rapi dibaca.
            $signAlign = ($n >= 3) ? 'center' : 'left';

            if ($n === 1) {
                // Satu penandatangan: kotak tetap di kolom KANAN (35%),
                // teks di dalamnya memakai $signAlign (kiri, sesuai aturan
                // di atas karena n < 3). table-layout:fixed mengunci lebar
                // kolom 65%/35% apa adanya, supaya kolom nama tidak ikut
                // melebar saat isinya dipaksa satu baris (nowrap).
                $htmlTT .= '<table width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;"><tr>';
                $htmlTT .= '<td width="65%"></td>';
                $htmlTT .= '<td width="35%" style="text-align:' . $signAlign . '; vertical-align:top;">';
                $htmlTT .= '<div>' . $esc($tempatTanggal) . '</div>';
                $htmlTT .= $renderSignerBlock($pimpinanSigners[0]);
                $htmlTT .= '</td></tr></table>';
            } else {
                // 2+ penandatangan: tanggal ditaruh sebagai baris terpisah DI ATAS
                // grid, di kolom KANAN (posisi tetap seperti semula, tidak
                // berubah), memakai $signAlign yang sama dengan grid di
                // bawahnya (kiri utk 2 orang, tengah utk 3+) supaya konsisten
                // segaris. Grid di bawahnya 2 kolom per baris; kolom bisa
                // diisi label opsional (mis. "Mengetahui,").
                $htmlTT .= '<table width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;"><tr>';
                $htmlTT .= '<td width="50%"></td>';
                $htmlTT .= '<td width="50%" style="text-align:' . $signAlign . ';">' . $esc($tempatTanggal) . '</td>';
                $htmlTT .= '</tr></table>';
                for ($i = 0; $i < $n; $i += 2) {
                    $isLastRow = ($i + 2) >= $n;
                    $isLoneOdd = $isLastRow && ($n - $i === 1);

                    $rowMarginTop = $isLoneOdd ? 40 : 16;
                    $htmlTT .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:' . $rowMarginTop . 'px; table-layout:fixed;"><tr>';
                    if ($isLoneOdd) {
                        // Sisa ganjil terakhir: satu blok, memakai $signAlign yang sama.
                        $htmlTT .= '<td width="100%" style="text-align:' . $signAlign . '; vertical-align:top;">' . $renderSignerBlock($pimpinanSigners[$i]) . '</td>';
                    } else {
                        $htmlTT .= '<td width="50%" style="text-align:' . $signAlign . '; vertical-align:top;">' . $renderSignerBlock($pimpinanSigners[$i]) . '</td>';
                        $htmlTT .= '<td width="50%" style="text-align:' . $signAlign . '; vertical-align:top;">' . $renderSignerBlock($pimpinanSigners[$i + 1]) . '</td>';
                    }
                    $htmlTT .= '</tr></table>';
                }
            }

            $htmlTT .= '</div>';
            $html .= $htmlTT;
        }

        $html .= '</div>';
        return $html;
    }


    public function submitTindakLanjut()
    {
        checkLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab');
            exit;
        }
        $reportId = intval($_POST['report_id'] ?? 0);
        $tw = intval($_POST['tw'] ?? 0);
        $userId = intval($_SESSION['user']['id'] ?? 0);

        $report = $this->getReportById($reportId);
        if (!$report || (intval($report['user_id']) !== $userId && !$this->reportBelongsToMyBagian($report))) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }

        $triwulan = $this->getTriwulan($reportId, $tw);
        if (!$triwulan) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Data triwulan tidak ditemukan.'));
            exit;
        }

        $rencana = trim($_POST['sicakabRencanaTL'] ?? '');
        $batasWaktu = trim($_POST['sicakabBatasWaktuTL'] ?? '');
        $linkTL = trim($_POST['sicakabLinkDokumenTL'] ?? '');
        $fileTL = '';
        if (!empty($_POST['sicakabUseDokumenTL'])) {
            $fileTL = $this->handleUpload('sicakabUploadDokumenTL');
        }

        $stmt = $this->pdo->prepare('UPDATE sicakab_triwulan SET tindak_lanjut_rencana = ?, tindak_lanjut_batas_waktu = ?, tindak_lanjut_link = ?, tindak_lanjut_file = ?, status = ? WHERE id = ?');
        $stmt->execute([$rencana, $batasWaktu ?: null, $linkTL, $fileTL, 'menunggu_pelaksanaan_tl', $triwulan['id']]);

        header('Location: index.php?route=si-cakab&id=' . $reportId . '&action=detail&tw=' . $tw . '&ok=1&ok_msg=' . urlencode('Rencana tindak lanjut berhasil disimpan. Silakan lengkapi hasil pelaksanaan setelah tanggal evaluasi tercapai.'));
        exit;
    }

    public function submitHasilTindakLanjut()
    {
        checkLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab');
            exit;
        }
        $reportId = intval($_POST['report_id'] ?? 0);
        $tw = intval($_POST['tw'] ?? 0);
        $userId = intval($_SESSION['user']['id'] ?? 0);

        $report = $this->getReportById($reportId);
        if (!$report || (intval($report['user_id']) !== $userId && !$this->reportBelongsToMyBagian($report))) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }

        $triwulan = $this->getTriwulan($reportId, $tw);
        if (!$triwulan) {
            header('Location: index.php?route=si-cakab&error_msg=' . urlencode('Data triwulan tidak ditemukan.'));
            exit;
        }
        // Hanya boleh mengisi hasil pelaksanaan jika tahap 1 (rencana TL) sudah dikirim
        // dan belum pernah mengisi hasil sebelumnya.
        if ($triwulan['status'] !== 'menunggu_pelaksanaan_tl') {
            header('Location: index.php?route=si-cakab&id=' . $reportId . '&action=detail&tw=' . $tw . '&error_msg=' . urlencode('Rencana tindak lanjut belum dikirim atau hasil sudah pernah diisi.'));
            exit;
        }

        $hasil = trim($_POST['sicakabHasilTL'] ?? '');
        $linkHasil = trim($_POST['sicakabLinkHasilTL'] ?? '');
        $fileHasilJson = null;
        if (!empty($_POST['sicakabUseDokumenHasilTL'])) {
            $fileNames = $this->handleMultiUpload('sicakabUploadHasilTL');
            if (!empty($fileNames)) {
                $fileHasilJson = json_encode($fileNames, JSON_UNESCAPED_UNICODE);
            }
        }

        $stmt = $this->pdo->prepare('UPDATE sicakab_triwulan SET tindak_lanjut_hasil = ?, tindak_lanjut_hasil_link = ?, tindak_lanjut_hasil_file = ?, status = ? WHERE id = ?');
        $stmt->execute([$hasil, $linkHasil, $fileHasilJson, 'tindak_lanjut_dikirim', $triwulan['id']]);

        header('Location: index.php?route=si-cakab&id=' . $reportId . '&action=detail&tw=' . $tw . '&ok=1&ok_msg=' . urlencode('Hasil pelaksanaan tindak lanjut berhasil dikirim.'));
        exit;
    }

    

    public function adminList()
    {
        checkLogin();
        if (!$this->canEvaluasi()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $reports = $this->getAllReports();

        $reportData = [];
        foreach ($reports as $r) {
            $triwulans = $this->getTriwulansForReport($r['id']);
            $existingTws = array_column($triwulans, 'tw');
            $latestStatus = !empty($triwulans) ? end($triwulans)['status'] : null;
            $reportData[] = array_merge($r, [
                'triwulans'    => $triwulans,
                'existing_tws' => $existingTws,
                'latest_status' => $latestStatus,
            ]);
        }

        return $this->render('sicakab/admin_list', [
            'reports' => $reportData,
            // Hapus laporan tetap eksklusif untuk super_admin, dipakai di view untuk sembunyikan tombol Hapus.
            'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function adminDetail()
    {
        checkLogin();
        if (!$this->canEvaluasi()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $id = intval($_GET['id'] ?? 0);
        $tw = intval($_GET['tw'] ?? 0);
        if ($tw < 1 || $tw > 4) $tw = 1;

        $report = $this->getReportById($id);
        if (!$report) {
            header('Location: index.php?route=si-cakab-evaluasi&error_msg=' . urlencode('Laporan tidak ditemukan.'));
            exit;
        }

        $triwulan = $this->getTriwulan($id, $tw);
        $allTriwulans = $this->getTriwulansForReport($id);
        $existingTws = array_column($allTriwulans, 'tw');

        return $this->render('sicakab/admin_detail', [
            'report' => $report,
            'triwulan' => $triwulan,
            'tw' => $tw,
            'existingTws' => $existingTws,
            'allTriwulans' => $allTriwulans,
        ]);
    }

    public function adminSubmitEvaluasi()
    {
        checkLogin();
        if (!$this->canEvaluasi()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab-evaluasi');
            exit;
        }

        $reportId = intval($_POST['report_id'] ?? 0);
        $tw = intval($_POST['tw'] ?? 0);
        $adminId = intval($_SESSION['user']['id'] ?? 0);
        $tidakAdaEvaluasi = !empty($_POST['tidak_ada_evaluasi']);
        $hasil = trim($_POST['evaluasi_hasil'] ?? '');
        $rekomendasi = trim($_POST['evaluasi_rekomendasi'] ?? '');

        $triwulan = $this->getTriwulan($reportId, $tw);
        if (!$triwulan) {
            header('Location: index.php?route=si-cakab-evaluasi&error_msg=' . urlencode('Data triwulan tidak ditemukan.'));
            exit;
        }

        if ($tidakAdaEvaluasi) {
            $stmt = $this->pdo->prepare('UPDATE sicakab_triwulan SET evaluasi_by = ?, evaluasi_at = NOW(), status = ? WHERE id = ?');
            $stmt->execute([$adminId, 'tidak_ada_evaluasi', $triwulan['id']]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE sicakab_triwulan SET evaluasi_hasil = ?, evaluasi_rekomendasi = ?, evaluasi_by = ?, evaluasi_at = NOW(), status = ? WHERE id = ?');
            $stmt->execute([$hasil, $rekomendasi, $adminId, 'sudah_dievaluasi', $triwulan['id']]);
        }

        header('Location: index.php?route=si-cakab-evaluasi-detail&id=' . $reportId . '&tw=' . $tw . '&ok=1&ok_msg=' . urlencode('Evaluasi berhasil dikirim.'));
        exit;
    }

    

    public function setTargetForm()
    {
        checkLogin();
        if (!$this->canManageSicakab()) {
            header('Location: index.php?route=dashboard');
            exit;
        }

        $dropdownModel = new SicakabDropdownItem($this->pdo);
        $tree = $dropdownModel->buildTree();
        $sicakabTreeJson = json_encode($tree, JSON_UNESCAPED_UNICODE);

        $bagianOptions = [];
        foreach ($tree as $id => $node) {
            $label = $node['label'];
            // "Tujuan, Sasaran, dan Program" sengaja TIDAK di-skip lagi supaya
            // super_admin/pimpinan bisa menetapkan Target untuk Bagian ini
            // (sebelumnya tidak ada seorang pun yang bisa mengisinya).
            $bagianOptions[$id] = $label;
        }

        $allTargets = $this->pdo->query('SELECT t.*, (SELECT COUNT(*) FROM sicakab_reports WHERE target_id = t.id) AS report_count FROM sicakab_targets t ORDER BY t.tahun DESC, t.bagian ASC, t.id DESC')->fetchAll();
        $targetData = [];
        foreach ($allTargets as $t) {
            $reportCount = intval($t['report_count'] ?? 0);
            $bagianKeyId = $this->findBagianKeyByLabel($t['bagian'] ?? '', $tree);
            $targetData[] = array_merge($t, ['report_count' => $reportCount, 'bagian_key' => $bagianKeyId ? intval($bagianKeyId) : '']);
        }

        $satuanModel = new SicakabSatuan($this->pdo);
        $satuanOptions = $satuanModel->allActive();

        return $this->render('sicakab/set_target', [
            'bagianOptions' => $bagianOptions,
            'targets' => $targetData,
            'sicakabTreeJson' => $sicakabTreeJson,
            'satuanOptions' => $satuanOptions,
            'satuanModel' => $satuanModel,
        ]);
    }

    public function storeTarget()
    {
        checkLogin();
        if (!$this->canManageSicakab()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab-target');
            exit;
        }

        $bagian = trim($_POST['sicakabLv1_text'] ?? '');
        $subBagian = trim($_POST['sicakabLv2_text'] ?? '');
        $programKegiatan = trim($_POST['sicakabLv3_text'] ?? '');
        $indikator = trim($_POST['sicakabLv4_text'] ?? '');
        $tahun = intval($_POST['sicakabTahun'] ?? 0);
        $targetDokumen = intval($_POST['sicakabTargetDokumen'] ?? 0);
        $satuanModel = new SicakabSatuan($this->pdo);
        $satuanTarget = trim($_POST['sicakabSatuanTarget'] ?? 'dokumen');
        $satuanItem = $satuanModel->findActiveByKey($satuanTarget);
        if (!$satuanItem) {
            $satuanTarget = 'dokumen';
            $satuanItem = $satuanModel->findActiveByKey('dokumen');
        }
        if ($satuanItem && intval($satuanItem['is_percen']) === 1 && $targetDokumen > 100) {
            $targetDokumen = 100;
        }

        if ($bagian === '' || $tahun <= 0 || $targetDokumen <= 0) {
            header('Location: index.php?route=si-cakab-target&error_msg=' . urlencode('Mohon lengkapi semua field yang wajib diisi.'));
            exit;
        }

        $dupCheck = $this->pdo->prepare('SELECT id FROM sicakab_targets WHERE bagian = ? AND sub_bagian = ? AND program_kegiatan = ? AND indikator_kinerja = ? AND tahun = ? LIMIT 1');
        $dupCheck->execute([$bagian, $subBagian, $programKegiatan, $indikator, $tahun]);
        if ($dupCheck->fetch()) {
            header('Location: index.php?route=si-cakab-target&error_msg=' . urlencode('Target untuk Program/Kegiatan dan Indikator Kinerja ini pada tahun tersebut sudah ada.'));
            exit;
        }

        $adminId = intval($_SESSION['user']['id'] ?? 0);
        $this->pdo->prepare('INSERT INTO sicakab_targets (bagian, sub_bagian, program_kegiatan, indikator_kinerja, tahun, target_dokumen, satuan_target, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$bagian, $subBagian, $programKegiatan, $indikator, $tahun, $targetDokumen, $satuanTarget, $adminId]);

        header('Location: index.php?route=si-cakab-target&ok=1&ok_msg=' . urlencode('Target berhasil disimpan.'));
        exit;
    }

    public function deleteTarget()
    {
        checkLogin();
        if (!$this->canManageSicakab()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: index.php?route=si-cakab-target');
            exit;
        }

        $this->pdo->prepare('DELETE FROM sicakab_targets WHERE id = ?')->execute([$id]);

        header('Location: index.php?route=si-cakab-target&ok=1&ok_msg=' . urlencode('Target berhasil dihapus.'));
        exit;
    }

    public function updateTarget()
    {
        checkLogin();
        if (!$this->canManageSicakab()) {
            header('Location: index.php?route=dashboard');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=si-cakab-target');
            exit;
        }

        $id = intval($_POST['target_id'] ?? 0);
        if ($id <= 0) {
            header('Location: index.php?route=si-cakab-target&error_msg=' . urlencode('Target tidak ditemukan.'));
            exit;
        }

        $bagian = trim($_POST['sicakabLv1_text'] ?? '');
        $subBagian = trim($_POST['sicakabLv2_text'] ?? '');
        $programKegiatan = trim($_POST['sicakabLv3_text'] ?? '');
        $indikator = trim($_POST['sicakabLv4_text'] ?? '');
        $tahun = intval($_POST['sicakabTahun'] ?? 0);
        $targetDokumen = intval($_POST['sicakabTargetDokumen'] ?? 0);
        $satuanModel = new SicakabSatuan($this->pdo);
        $satuanTarget = trim($_POST['sicakabSatuanTarget'] ?? 'dokumen');
        $satuanItem = $satuanModel->findActiveByKey($satuanTarget);
        if (!$satuanItem) {
            $satuanTarget = 'dokumen';
            $satuanItem = $satuanModel->findActiveByKey('dokumen');
        }
        if ($satuanItem && intval($satuanItem['is_percen']) === 1 && $targetDokumen > 100) {
            $targetDokumen = 100;
        }

        if ($bagian === '' || $tahun <= 0 || $targetDokumen <= 0) {
            header('Location: index.php?route=si-cakab-target&error_msg=' . urlencode('Mohon lengkapi semua field yang wajib diisi.'));
            exit;
        }

        $this->pdo->prepare('UPDATE sicakab_targets SET bagian = ?, sub_bagian = ?, program_kegiatan = ?, indikator_kinerja = ?, tahun = ?, target_dokumen = ?, satuan_target = ? WHERE id = ?')
            ->execute([$bagian, $subBagian, $programKegiatan, $indikator, $tahun, $targetDokumen, $satuanTarget, $id]);

        header('Location: index.php?route=si-cakab-target&ok=1&ok_msg=' . urlencode('Target berhasil diperbarui.'));
        exit;
    }
}