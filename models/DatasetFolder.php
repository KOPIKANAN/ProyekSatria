<?php
// Folder dataset = tema (judul + lingkup). Laporan tiap tahun tetap disimpan di tabel `datasets`
// sebagai file CSV, sehingga katalog, approvals, dan dashboard lama tetap berjalan.
class DatasetFolder
{
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    public function all()
    {
        // Sinkron otomatis: tema baru yang dibuat admin lewat alur lama ikut muncul.
        $this->pdo->exec("INSERT IGNORE INTO dataset_folders (name, category) SELECT DISTINCT title, category FROM datasets WHERE title <> '' AND category <> ''");
        $rows = $this->pdo->query('SELECT * FROM dataset_folders ORDER BY category, name')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) $r['cols'] = $this->columns($r);
        return $rows;
    }

    public function find($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM dataset_folders WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if ($r) $r['cols'] = $this->columns($r);
        return $r ?: null;
    }

    // Kolom tersimpan; kalau kosong ambil dari header CSV terakhir tema ini.
    private function columns($f)
    {
        $c = json_decode((string)$f['columns'], true);
        if ($c) return $c;
        $st = $this->pdo->prepare("SELECT file_path FROM datasets WHERE title = ? AND category = ? AND file_path LIKE '%.csv' ORDER BY id DESC LIMIT 1");
        $st->execute([$f['name'], $f['category']]);
        $file = $st->fetchColumn();
        $csv = $file ? self::readCsv($file) : null;
        return $csv && $csv[0] ? $csv[0] : ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'];
    }

    public function saveColumns($id, $cols)
    {
        $this->pdo->prepare('UPDATE dataset_folders SET columns = ? WHERE id = ?')->execute([json_encode(array_values($cols), JSON_UNESCAPED_UNICODE), $id]);
    }

    // Baca CSV (pemisah ; atau ,) -> [header, rows]
    public static function readCsv($file)
    {
        $path = rtrim(UPLOAD_DATASETS_PATH, '/\\') . '/' . basename($file);
        if (!is_file($path) || ($h = fopen($path, 'r')) === false) return null;
        $first = (string)fgets($h);
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($h);
        $data = [];
        while (($row = fgetcsv($h, 0, $sep)) !== false) {
            if ($row === [null]) continue;
            $data[] = array_map(function ($v) { return trim((string)$v); }, $row);
        }
        fclose($h);
        if (!$data) return null;
        $data[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0][0]);
        $header = $data[0];
        while ($header && end($header) === '') array_pop($header);
        return [$header, array_map(function ($r) use ($header) { return array_slice(array_pad($r, count($header), ''), 0, count($header)); }, array_slice($data, 1))];
    }

    public static function writeCsv($cols, $rows, $slug)
    {
        $name = time() . '_DATASET-' . preg_replace('/[^A-Za-z0-9]+/', '-', strtoupper($slug)) . '.csv';
        $h = fopen(rtrim(UPLOAD_DATASETS_PATH, '/\\') . '/' . $name, 'w');
        fwrite($h, "\xEF\xBB\xBF");
        fputcsv($h, $cols, ';');
        foreach ($rows as $r) fputcsv($h, $r, ';');
        fclose($h);
        return $name;
    }
}
