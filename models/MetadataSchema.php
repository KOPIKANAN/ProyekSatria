<?php
class MetadataSchema {
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    
    private function defaultFields() {
        return [
            ['nama_field' => 'Instansi Produsen'],
            ['nama_field' => 'Penanggung Jawab'],
            ['nama_field' => 'Sumber Data'],
            ['nama_field' => 'Cakupan Wilayah'],
            ['nama_field' => 'Satuan Data'],
            ['nama_field' => 'Keterangan Tambahan'],
        ];
    }

    public function getByKategori($kategoriId) {
        $stmt = $this->pdo->prepare('SELECT id, nama_field, tipe_field FROM metadata_schema WHERE kategori_id = ? ORDER BY id ASC');
        $stmt->execute([$kategoriId]);
        $rows = $stmt->fetchAll();
        if (!empty($rows)) {
            
            foreach ($rows as &$r) {
                $r['nama_field'] = rtrim(trim((string)$r['nama_field']), ';');
            }
            unset($r);
            return $rows;
        }
        
        return $this->defaultFields();
    }

    public function addFields($kategoriId, $fields) {
        $stmt = $this->pdo->prepare('INSERT INTO metadata_schema (kategori_id, nama_field, tipe_field) VALUES (?, ?, ?)');
        foreach ($fields as $f) {
            $name = is_array($f) ? ($f['nama_field'] ?? '') : (string)$f;
            $type = is_array($f) ? ($f['tipe_field'] ?? 'text') : 'text';
            if (!$name) continue;
            $stmt->execute([$kategoriId, $name, $type]);
        }
    }
}