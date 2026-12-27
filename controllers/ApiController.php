<?php
class ApiController
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function datasets()
    {
        $stmt = $this->pdo->query("SELECT category, COUNT(*) AS cnt FROM datasets WHERE category IS NOT NULL AND TRIM(category) != '' GROUP BY category ORDER BY cnt DESC");
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $r) {
            $result[] = ['category' => $r['category'], 'count' => intval($r['cnt'])];
        }
        return $result;
    }
    public function inovasi()
    {
        $categories = ['Inovasi Daerah', 'Invensi Inovasi'];
        $placeholders = implode(',', array_fill(0, count($categories), '?'));
        $stmt = $this->pdo->prepare("SELECT year, COUNT(*) AS cnt FROM datasets WHERE category IN ($placeholders) AND year IS NOT NULL GROUP BY year ORDER BY year ASC");
        $stmt->execute($categories);
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $r) {
            $result[] = ['year' => strval($r['year']), 'count' => intval($r['cnt'])];
        }
        return $result;
    }
    
    
    
    
    public function metricSeries($metricType)
    {
        $valid = Dataset::dashboardMetricOptions();
        if (!array_key_exists($metricType, $valid)) {
            return ['labels' => [], 'data' => [], 'error' => 'Jenis data tidak valid'];
        }
        $dm = new DatasetMetric($this->pdo);
        return $dm->seriesByType($metricType);
    }
    
    
    
    
    public function metricByBidang($metricType)
    {
        $valid = Dataset::dashboardMetricOptions();
        if (!array_key_exists($metricType, $valid)) {
            return ['labels' => [], 'data' => [], 'error' => 'Jenis data tidak valid'];
        }
        $dm = new DatasetMetric($this->pdo);
        return $dm->seriesByBidang($metricType);
    }
    
    
    
    
    public function datasetsByBidang()
    {
        $ds = new Dataset($this->pdo);
        return $ds->countByBidang();
    }
    
    
    public function catalogDetail($id)
    {
        $ds = new Dataset($this->pdo);
        $d = $ds->find(intval($id));
        if (!$d) return null;
        $ownerDivisi = null;
        if (!empty($d['user_id'])) {
            $stmt = $this->pdo->prepare('SELECT divisi FROM users WHERE id = ?');
            $stmt->execute([$d['user_id']]);
            $u = $stmt->fetch();
            $ownerDivisi = $u ? $u['divisi'] : null;
        }
        $lingkup = $ds->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $ownerDivisi);
        $desc = trim((string)($d['description'] ?? ''));
        if ($desc === '') {
            $desc = 'Dataset ini berisi informasi mengenai ' . $d['title'] . '.';
        } else {
            $periodPos = strpos($desc, '.');
            if ($periodPos !== false) {
                $desc = substr($desc, 0, $periodPos + 1);
            }
        }
        $datasetId = intval($d['id']);
        // Hanya file yang masih benar-benar ada di folder uploads/datasets yang
        // boleh dianggap valid. Ini mencegah file yang sudah dihapus dari disk
        // (tapi referensinya masih tersisa di kolom lama datasets.file_path/pdf_path)
        // tetap muncul sebagai tautan unduh/lihat yang rusak di katalog.
        $existsInUploads = function ($fp) {
            $fp = trim((string)$fp);
            if ($fp === '') return false;
            $full = rtrim(UPLOAD_DATASETS_PATH, '/\\') . DIRECTORY_SEPARATOR . basename($fp);
            return is_file($full);
        };
        $csvFiles = [];
        $excelFiles = [];
        $pdfFiles = [];
        $docFiles = [];
        $stmt = $this->pdo->prepare('SELECT file_path FROM dataset_files WHERE dataset_id = ?');
        $stmt->execute([$datasetId]);
        foreach ($stmt->fetchAll() as $row) {
            $fp = trim((string)($row['file_path'] ?? ''));
            if ($fp === '' || !$existsInUploads($fp)) continue;
            $ext = strtolower(pathinfo($fp, PATHINFO_EXTENSION));
            if ($ext === 'csv' && !in_array($fp, $csvFiles, true)) $csvFiles[] = $fp;
            elseif (in_array($ext, ['xls', 'xlsx'], true) && !in_array($fp, $excelFiles, true)) $excelFiles[] = $fp;
            elseif ($ext === 'pdf' && !in_array($fp, $pdfFiles, true)) $pdfFiles[] = $fp;
            elseif (in_array($ext, ['doc', 'docx'], true) && !in_array($fp, $docFiles, true)) $docFiles[] = $fp;
        }
        $stmt = $this->pdo->prepare('SELECT file_path FROM dataset_pdfs WHERE dataset_id = ?');
        $stmt->execute([$datasetId]);
        foreach ($stmt->fetchAll() as $row) {
            $fp = trim((string)($row['file_path'] ?? ''));
            if ($fp === '' || !$existsInUploads($fp) || in_array($fp, $pdfFiles, true)) continue;
            $pdfFiles[] = $fp;
        }
        // Tabel dataset_docs menyimpan dokumen metadata (doc/docx) yang diupload
        // lewat field "metadata" pada form dataset. Sebelumnya tabel ini tidak
        // pernah dibaca di sini, sehingga dokumen docx tidak pernah muncul di katalog.
        $stmt = $this->pdo->prepare('SELECT file_path FROM dataset_docs WHERE dataset_id = ?');
        $stmt->execute([$datasetId]);
        foreach ($stmt->fetchAll() as $row) {
            $fp = trim((string)($row['file_path'] ?? ''));
            if ($fp === '' || !$existsInUploads($fp) || in_array($fp, $docFiles, true)) continue;
            $docFiles[] = $fp;
        }
        $mainFile = trim((string)($d['file_path'] ?? ''));
        if ($mainFile !== '' && $existsInUploads($mainFile)) {
            $ext = strtolower(pathinfo($mainFile, PATHINFO_EXTENSION));
            if ($ext === 'csv' && !in_array($mainFile, $csvFiles, true)) $csvFiles[] = $mainFile;
            elseif (in_array($ext, ['xls', 'xlsx'], true) && !in_array($mainFile, $excelFiles, true)) $excelFiles[] = $mainFile;
            elseif ($ext === 'pdf' && !in_array($mainFile, $pdfFiles, true)) $pdfFiles[] = $mainFile;
            elseif (in_array($ext, ['doc', 'docx'], true) && !in_array($mainFile, $docFiles, true)) $docFiles[] = $mainFile;
        }
        $pdfPath = trim((string)($d['pdf_path'] ?? ''));
        if ($pdfPath !== '' && $existsInUploads($pdfPath) && !in_array($pdfPath, $pdfFiles, true)) $pdfFiles[] = $pdfPath;
        $metaPath = trim((string)($d['metadata_path'] ?? ''));
        if ($metaPath !== '' && $existsInUploads($metaPath) && !in_array($metaPath, $docFiles, true)) $docFiles[] = $metaPath;
        $canDownload = DatasetPermission::canAccess($this->pdo, [
            'title' => $d['title'] ?? '',
            'category' => $d['category'] ?? '',
            'user_id' => $d['user_id'] ?? null,
            'owner_divisi' => $ownerDivisi,
        ], $_SESSION['user'] ?? []);
        // Katalog dataset publik: pengunjung yang belum login tetap boleh MELIHAT
        // (preview) filenya di browser walau tidak berhak mengunduh, supaya
        // pengalamannya setara dengan pengguna yang sudah login. Untuk pengguna
        // yang sudah login, hak lihat tetap mengikuti hak unduh (per-divisi) seperti
        // semula.
        $canView = !isset($_SESSION['user']) ? true : $canDownload;
        return [
            'id' => $datasetId,
            'title' => $d['title'],
            'bidang' => $lingkup,
            'year' => $d['tahun_data'] ?? $d['year'] ?? '',
            'description' => $desc,
            'file_path' => $d['file_path'] ?? '',
            'metadata_path' => $d['metadata_path'] ?? '',
            'pdf_path' => $d['pdf_path'] ?? '',
            'csv_files' => $csvFiles,
            'excel_files' => $excelFiles,
            'pdfs' => $pdfFiles,
            'docs' => $docFiles,
            'can_download' => $canDownload,
            'can_view' => $canView,
        ];
    }
    public function peneliti()
    {
        $stmt = $this->pdo->query('SELECT id, name, institution, field FROM peneliti ORDER BY id DESC');
        return $stmt->fetchAll();
    }
    public function penelitiGender()
    {
        $stmt = $this->pdo->query("SELECT id, title, category, file_path FROM datasets WHERE file_path IS NOT NULL AND TRIM(file_path) <> '' AND (LOWER(title) LIKE '%peneliti%' OR LOWER(category) LIKE '%peneliti%' OR LOWER(file_path) LIKE '%peneliti%') ORDER BY id DESC LIMIT 50");
        $rows = $stmt ? $stmt->fetchAll() : [];
        foreach ($rows as $r) {
            $title = strtolower(trim((string)($r['title'] ?? '')));
            $category = strtolower(trim((string)($r['category'] ?? '')));
            $file = trim((string)($r['file_path'] ?? ''));
            if ($file === '') continue;
            $path = UPLOAD_DATASETS_PATH . '/' . $file;
            if (!file_exists($path)) continue;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'csv') {
                $data = $this->parsePenelitiGenderCsv($path);
                if ($data) return $data;
            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                $data = $this->parsePenelitiGenderExcel($path);
                if ($data) return $data;
            }
        }
        $candidates = [];
        foreach (['csv', 'xls', 'xlsx'] as $ext) {
            $files = glob(UPLOAD_DATASETS_PATH . '/*peneliti*.' . $ext) ?: [];
            foreach ($files as $f) {
                if (is_file($f)) $candidates[] = $f;
            }
        }
        usort($candidates, function ($a, $b) {
            return @filemtime($b) <=> @filemtime($a);
        });
        foreach ($candidates as $path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'csv') {
                $data = $this->parsePenelitiGenderCsv($path);
                if ($data) return $data;
            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                $data = $this->parsePenelitiGenderExcel($path);
                if ($data) return $data;
            }
        }
        return [];
    }
    private function parsePenelitiGenderCsv($path)
    {
        $fh = fopen($path, 'r');
        if ($fh === false) {
            return [];
        }
        $headerFound = false;
        $idxRegion = null;
        $idxMale = null;
        $idxFemale = null;
        $idxTotal = null;
        $result = [];
        while (($row = fgetcsv($fh)) !== false) {
            $cells = array_map(function ($v) {
                return trim((string)$v);
            }, $row);
            $lower = array_map('strtolower', $cells);
            if (!$headerFound) {
                $isHeader = false;
                foreach ($lower as $c) {
                    if (str_replace(' ', '', $c) === 'kabupaten/kota') {
                        $isHeader = true;
                        break;
                    }
                }
                if (!$isHeader) {
                    continue;
                }
                $headerFound = true;
                foreach ($lower as $i => $c) {
                    $key = str_replace([' ', '-', '_'], '', $c);
                    if ($key === 'kabupaten/kota') $idxRegion = $i;
                    elseif (strpos($key, 'laki') !== false) $idxMale = $i;
                    elseif (strpos($key, 'perempuan') !== false) $idxFemale = $i;
                    elseif ($key === 'total') $idxTotal = $i;
                }
                continue;
            }
            $region = (!is_null($idxRegion) && isset($cells[$idxRegion])) ? $cells[$idxRegion] : '';
            $maleRaw = (!is_null($idxMale) && isset($cells[$idxMale])) ? $cells[$idxMale] : '';
            $femaleRaw = (!is_null($idxFemale) && isset($cells[$idxFemale])) ? $cells[$idxFemale] : '';
            $totalRaw = (!is_null($idxTotal) && isset($cells[$idxTotal])) ? $cells[$idxTotal] : '';
            if ($region === '') {
                $nonEmpty = array_values(array_filter($cells, function ($v) {
                    return $v !== '';
                }));
                if (count($nonEmpty) >= 4) {
                    $region = $nonEmpty[0];
                    $maleRaw = $nonEmpty[1];
                    $femaleRaw = $nonEmpty[2];
                    $totalRaw = $nonEmpty[3];
                }
            }
            if ($region === '') continue;
            if (strtolower($region) === 'total') break;
            $male = intval(preg_replace('/[^0-9]/', '', $maleRaw));
            $female = intval(preg_replace('/[^0-9]/', '', $femaleRaw));
            $total = intval(preg_replace('/[^0-9]/', '', $totalRaw));
            if ($total === 0) $total = $male + $female;
            $result[] = [
                'region' => $region,
                'male' => $male,
                'female' => $female,
                'total' => $total,
            ];
        }
        fclose($fh);
        return $result;
    }

    private function parsePenelitiGenderExcel($path)
    {
        $vendor = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($vendor)) {
            return [];
        }
        require_once $vendor;
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);
            $data = $sheet ? $sheet->toArray(null, true, true, false) : [];
            if (!$data) return [];
            $headerRowIndex = null;
            for ($i = 0; $i < count($data); $i++) {
                $row = $data[$i] ?? [];
                foreach ($row as $cell) {
                    $c = strtolower(trim((string)$cell));
                    if (str_replace(' ', '', $c) === 'kabupaten/kota') {
                        $headerRowIndex = $i;
                        break 2;
                    }
                }
            }
            if (is_null($headerRowIndex)) return [];
            $header = array_map(function ($v) {
                return strtolower(trim((string)$v));
            }, $data[$headerRowIndex] ?? []);
            $idxRegion = null;
            $idxMale = null;
            $idxFemale = null;
            $idxTotal = null;
            foreach ($header as $i => $c) {
                $key = str_replace([' ', '-', '_'], '', $c);
                if ($key === 'kabupaten/kota') $idxRegion = $i;
                elseif (strpos($key, 'laki') !== false) $idxMale = $i;
                elseif (strpos($key, 'perempuan') !== false) $idxFemale = $i;
                elseif ($key === 'total') $idxTotal = $i;
            }
            $result = [];
            for ($i = $headerRowIndex + 1; $i < count($data); $i++) {
                $row = $data[$i] ?? [];
                $region = (!is_null($idxRegion) && isset($row[$idxRegion])) ? trim((string)$row[$idxRegion]) : '';
                if ($region === '') continue;
                if (strtolower($region) === 'total') break;
                $maleRaw = (!is_null($idxMale) && isset($row[$idxMale])) ? (string)$row[$idxMale] : '';
                $femaleRaw = (!is_null($idxFemale) && isset($row[$idxFemale])) ? (string)$row[$idxFemale] : '';
                $totalRaw = (!is_null($idxTotal) && isset($row[$idxTotal])) ? (string)$row[$idxTotal] : '';
                $male = intval(preg_replace('/[^0-9]/', '', $maleRaw));
                $female = intval(preg_replace('/[^0-9]/', '', $femaleRaw));
                $total = intval(preg_replace('/[^0-9]/', '', $totalRaw));
                if ($total === 0) $total = $male + $female;
                $result[] = [
                    'region' => $region,
                    'male' => $male,
                    'female' => $female,
                    'total' => $total,
                ];
            }
            return $result;
        } catch (Throwable $e) {
            return [];
        }
    }
}
