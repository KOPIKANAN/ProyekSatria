<?php
// Perencanaan Dataset: template pertanyaan (per jenis data) + isian per dataset/tahun.
// Format pertanyaan: [label, tipe(text|radio|checkbox|date), default(string) | opsi(array)]
class Plan
{
    const JENIS = ['Data Statistik', 'Data Sektoral', 'Data Geospasial', 'LPPD'];
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    public function jenisList()
    {
        $db = $this->pdo->query("SELECT DISTINCT jenis_data FROM datasets WHERE jenis_data IS NOT NULL AND jenis_data <> ''")->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_unique(array_merge(self::JENIS, $db)));
    }

    public static function defaultSpec($jenis, $name = '')
    {
        $L = function ($t) { return explode(',', $t); };
        $text = function ($a, $v = []) { return array_map(function ($l) use ($v) { return [$l, 'text', $v[$l] ?? '']; }, $a); };
        $one = function ($l, $o) use ($L) { return [$l, 'radio', $L($o)]; };
        $many = function ($l, $o) use ($L) { return [$l, 'checkbox', $L($o)]; };
        $geo = $jenis === 'Data Geospasial';
        $nama = $geo ? 'Nama Data Geospasial' : ($jenis === 'Data Sektoral' ? 'Nama Data Sektoral' : 'Nama Data Statistik');
        $meta = $geo
            ? $L('Nama Data Geospasial,Abstrak,Kata Kunci,Wilayah Cakupan,Metode/Rumus Penghitungan,Jenis Geometri,Sistem Referensi Koordinat,Sistem Proyeksi,Skala,Format Data,Struktur Layer,Definisi Atribut,Kode Wilayah Geografis,Sumber Data,Tanggal Sumber,Metode Pengolahan,Tingkat Akses Keamanan')
            : array_merge([$nama], $L('Konsep,Definisi,Interpretasi,Metode/Rumus Penghitungan,Ukuran,Satuan,Klasifikasi Penyajian,Level,Variabel,Sumber Data,Periode Referensi,Frekuensi Pemutakhiran,Keteraksesan,Metadata Pendukung'));
        $jadwal = [];
        foreach ($L('Perencanaan,Pelaksanaan/Pengumpulan,Pengelolaan,Analisis,Penyajian') as $k) {
            $jadwal[] = [$k . ' - Tanggal Mulai', 'date', ''];
            $jadwal[] = [$k . ' - Tanggal Akhir', 'date', ''];
        }
        $var = [];
        foreach ([1, 2, 3] as $i) $var = array_merge($var, $text(['Variabel ' . $i, 'Uraian Variabel ' . $i]));
        return [
            ['A. Identitas Produsen Data', $text($L('Nama Perangkat Daerah,Unit Kerja,Alamat Lengkap Instansi Penyelenggara,Telepon,E-mail,Nama PIC,Jabatan PIC,Kontak,Pengelola,Jabatan Pengelola,Tahun Perencanaan'), [
                'Nama Perangkat Daerah' => 'Badan Riset dan Inovasi Daerah Provinsi Jawa Timur',
                'Unit Kerja' => 'Sekretariat – Tim Kerja Penyusunan Program dan Anggaran',
                'Alamat Lengkap Instansi Penyelenggara' => 'Jl. Gayung Kebonsari No.56, Gayungan, Kec. Gayungan, Surabaya, Jawa Timur 60235',
                'Telepon' => '(031) 8290738', 'E-mail' => 'balitbangjatim@gmail.com',
                'Pengelola' => 'Dicky Bayu Nur Rachman, S.I.P.', 'Jabatan Pengelola' => 'Penata Kelola Pemerintahan'])],
            ['B. Informasi Metadata', $text($meta, [$nama => $name])],
            ['C.1 Perencanaan', $text(['Latar Belakang Kegiatan', 'Tujuan Kegiatan'])],
            ['C.2 Rencana Jadwal Kegiatan', $jadwal],
            ['C.3 Variabel yang Dikumpulkan', $var],
            ['D. Desain Kegiatan', array_merge([$one('Frekuensi Kegiatan', 'Hanya Sekali,Berulang'), $one('Tingkat Frekuensi', 'Harian,Mingguan,Bulanan,Empat Bulanan,Semesteran,Tahunan'),
                $one('Cakupan Wilayah Pengumpulan Data', 'Seluruh Wilayah Indonesia,Sebagian Wilayah Indonesia')], $text(['Wilayah Pengumpulan Data']),
                [$many('Metode Pengumpulan Data', 'Wawancara,Mengisi Kuesioner Sendiri,Observasi,Pengumpulan Data Sekunder,Lainnya')], $text(['Metode Lainnya']),
                [$many('Sarana Pengumpulan Data', 'PAPI,CAPI,CATI,CAWI,Mail,Lainnya')], $text(['Sarana Lainnya']))],
            ['E. Pengumpulan Data', array_merge([$one('Petugas Pengumpulan Data', 'Staf instansi penyelenggara,Mitra/tenaga kontrak,Staf instansi penyelenggara dan mitra/tenaga kontrak'),
                $one('Pendidikan Terendah Petugas', '≤ SMP,SMA/SMK,Diploma I/II/III,Diploma IV/S1/S2/S3')], $text(['Supervisor/Penyelia/Pengawas', 'Pengumpul Data/Enumerator']),
                [$one('Pelatihan Petugas', 'Ya,Tidak'), $many('Metode Pemeriksaan Kualitas', 'Revisit,Supervisi,Task Force,Lainnya')], $text(['Pemeriksaan Lainnya']))],
            ['F. Pemanfaatan', $text($L('Nama Data,Kebutuhan Pemanfaatan Data,Tujuan Pemanfaatan Data,Calon Pengguna Data,Bentuk Pemanfaatan Data,Keluaran yang Diharapkan,Mekanisme Akses dan Penyampaian,Indikator Keberhasilan Pemanfaatan'), ['Nama Data' => $name])],
        ];
    }

    // Formulir Pelaporan Data bawaan; label "Nama PIC" & "Deskripsi" tersimpan ke kolom researcher & description.
    public static function defaultReportSpec()
    {
        return [['Informasi Pelaporan', [['Nama PIC', 'text', ''], ['Lampiran (PDF/DOC, opsional)', 'file', ''], ['Deskripsi', 'textarea', '']]]];
    }

        // Perencanaan yang diminta revisi, dibentuk seperti baris revisi dataset
    // supaya bisa tampil bersama di menu Revisi produsen.
    public function revisionRows($allowedLingkup = null)
    {
        $rows = $this->pdo->query("SELECT * FROM dataset_plans WHERE status = 'waiting_for_revision' ORDER BY COALESCE(updated_at, created_at) DESC")->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $p) {
            if ($allowedLingkup !== null && !in_array($p['category'], $allowedLingkup, true)) continue;
            $out[] = [
                'kind' => 'plan',
                'id' => (int)$p['id'],
                'dataset_id' => 0,
                'dataset_title' => 'Perencanaan ' . (int)$p['tahun'] . ' – ' . $p['dataset_title'],
                'created_at' => $p['updated_at'] ?: $p['created_at'],
                'note' => (string)$p['revision_note'],
                'deadline_at' => null,
                'status' => 'plan_revision',
                'plan_url' => 'index.php?route=plan&title=' . urlencode($p['dataset_title']) . '&category=' . urlencode($p['category']) . '&tahun=' . (int)$p['tahun'],
            ];
        }
        return $out;
    }
    public function reportSpec($jenis)
    {
        return $this->getTemplate('lapor:' . $jenis) ?: self::defaultReportSpec();
    }

    public function getTemplate($jenis)
    {
        $st = $this->pdo->prepare('SELECT sections FROM plan_templates WHERE jenis = ?');
        $st->execute([$jenis]);
        $j = $st->fetchColumn();
        return $j ? json_decode($j, true) : null;
    }

    // Template admin dipakai kalau ada; default teks bawaan (mis. nama dataset) tetap diisikan.
    public function spec($jenis, $name)
    {
        $base = self::defaultSpec($jenis, $name);
        $custom = $this->getTemplate($jenis);
        if (!$custom) return $base;
        $defs = [];
        foreach ($base as $s) foreach ($s[1] as $q) if (!is_array($q[2])) $defs[$q[0]] = $q[2];
        foreach ($custom as &$s) foreach ($s[1] as &$q) if (!is_array($q[2]) && $q[2] === '') $q[2] = $defs[$q[0]] ?? '';
        return $custom;
    }

    public function saveTemplate($jenis, $sections)
    {
        $st = $this->pdo->prepare('INSERT INTO plan_templates (jenis, sections) VALUES (?, ?) ON DUPLICATE KEY UPDATE sections = VALUES(sections)');
        return $st->execute([$jenis, json_encode($sections, JSON_UNESCAPED_UNICODE)]);
    }

    public function resetTemplate($jenis)
    {
        return $this->pdo->prepare('DELETE FROM plan_templates WHERE jenis = ?')->execute([$jenis]);
    }

    // Template CSV pelaporan per jenis data: ['cols' => [...], 'rows' => [[...]]]
    public function getCsv($jenis)
    {
        $st = $this->pdo->prepare('SELECT `columns`, `rows` FROM csv_templates WHERE jenis = ?');
        $st->execute([$jenis]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ? ['cols' => json_decode($r['columns'], true) ?: [], 'rows' => json_decode((string)$r['rows'], true) ?: []] : null;
    }

    public function saveCsv($jenis, $cols, $rows)
    {
        $st = $this->pdo->prepare('INSERT INTO csv_templates (jenis, `columns`, `rows`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `columns` = VALUES(`columns`), `rows` = VALUES(`rows`)');
        return $st->execute([$jenis, json_encode(array_values($cols), JSON_UNESCAPED_UNICODE), json_encode($rows, JSON_UNESCAPED_UNICODE)]);
    }

    public function find($title, $category, $tahun)
    {
        $st = $this->pdo->prepare('SELECT * FROM dataset_plans WHERE dataset_title = ? AND category = ? AND tahun = ?');
        $st->execute([$title, $category, $tahun]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById($id)
    {
        $st = $this->pdo->prepare('SELECT p.*, u.name AS user_name FROM dataset_plans p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Simpan/perbarui; setiap kirim ulang status kembali menunggu verifikator.
    public function save($title, $category, $jenis, $tahun, $answers, $userId)
    {
        $st = $this->pdo->prepare("INSERT INTO dataset_plans (dataset_title, category, jenis, tahun, answers, user_id, diunggah_at) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE jenis = VALUES(jenis), answers = VALUES(answers), user_id = VALUES(user_id), disetujui_at = IF(status_siklus IN ('disetujui','turun_status') OR status = 'waiting_for_revision', NULL, disetujui_at), turun_status_at = IF(status_siklus IN ('disetujui','turun_status') OR status = 'waiting_for_revision', NULL, turun_status_at), verifikasi_kembali_at = IF(status_siklus IN ('disetujui','turun_status') OR status = 'waiting_for_revision', NOW(), verifikasi_kembali_at), pernah_revisi = IF(status_siklus IN ('disetujui','turun_status') OR status = 'waiting_for_revision', 1, pernah_revisi), status_siklus = IF(status_siklus IN ('disetujui','turun_status') OR status = 'waiting_for_revision', 'proses_verifikasi_kembali', status_siklus), status = 'waiting_for_verification', revision_note = NULL");
        return $st->execute([$title, $category, $jenis, $tahun, json_encode($answers, JSON_UNESCAPED_UNICODE), $userId]);
    }

    public function listByTheme($title, $category)
    {
        $st = $this->pdo->prepare('SELECT id, tahun, status FROM dataset_plans WHERE dataset_title = ? AND category = ? ORDER BY tahun DESC');
        $st->execute([$title, $category]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function statusLabel($s)
    {
        $m = ['waiting_for_verification' => ['Menunggu Verifikator', 'bg-warning text-dark'], 'waiting_for_revision' => ['Perlu Revisi', 'bg-danger'], 'approved' => ['Disetujui', 'bg-success']];
        $x = $m[$s] ?? [$s, 'bg-secondary'];
        return '<span class="badge ' . $x[1] . '">' . htmlspecialchars($x[0]) . '</span>';
    }

    public function listAll($status = '')
    {
        $sql = 'SELECT p.*, u.name AS user_name FROM dataset_plans p LEFT JOIN users u ON u.id = p.user_id';
        $args = [];
        if ($status !== '') { $sql .= ' WHERE p.status = ?'; $args[] = $status; }
        $st = $this->pdo->prepare($sql . ' ORDER BY COALESCE(p.updated_at, p.created_at) DESC');
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

        // Ubah tahap siklus status (meniru DatasetController::updateStatus).
    public function updateSiklus($id, $stage, $revisi, $note)
    {
        $p = $this->findById($id);
        $stages = SiklusDataset::stages();
        if (!$p || !isset($stages[$stage])) return false;
        $revisi = $revisi && !in_array($stage, SiklusDataset::noRevisionStages(), true);
        $keys = array_keys($stages);
        $idx = array_search($stage, $keys, true);
        $changed = (SiklusDataset::current($p) !== $stage) || (SiklusDataset::needsRevision($p) !== $revisi) || $revisi;
        $sets = [];
        foreach ($keys as $i => $k) {
            $col = $stages[$k]['col'];
            if ($i > $idx) {
                $sets[] = "$col = NULL";
            } elseif ($i === $idx && $changed) {
                $sets[] = "$col = NOW()";
            } elseif ($k === 'diunggah') {
                $sets[] = "$col = COALESCE($col, created_at)";
            } elseif (!in_array($k, ['proses_verifikasi_kembali', 'turun_status'], true)) {
                $sets[] = "$col = COALESCE($col, NOW())";
            }
        }
        if ($revisi) $sets[] = 'pernah_revisi = 1';
        $legacy = ($stage === 'disetujui') ? 'approved' : ($revisi ? 'waiting_for_revision' : 'waiting_for_verification');
        $sql = 'UPDATE dataset_plans SET status_siklus = ?, status = ?, revision_note = ?, ' . implode(', ', $sets) . ' WHERE id = ?';
        return $this->pdo->prepare($sql)->execute([$stage, $legacy, $revisi ? $note : null, $id]);
    }
    public function setStatus($id, $status, $note = null)
    {
        return $this->pdo->prepare('UPDATE dataset_plans SET status = ?, revision_note = ? WHERE id = ?')->execute([$status, $note, $id]);
    }
}