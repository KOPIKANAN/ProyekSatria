<?php
class DatasetMetadata {
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }
    public function saveFields($datasetId, $kv) {
        $stmt = $this->pdo->prepare('INSERT INTO dataset_metadata (dataset_id, nama_field, nilai_field) VALUES (?, ?, ?)');
        foreach ($kv as $name => $value) {
            if ($name === '' || $value === null) continue;
            $stmt->execute([$datasetId, $name, $value]);
        }
    }
    public function getByDataset($datasetId) {
        $stmt = $this->pdo->prepare('SELECT nama_field, nilai_field FROM dataset_metadata WHERE dataset_id = ? ORDER BY id ASC');
        $stmt->execute([$datasetId]);
        return $stmt->fetchAll();
    }
    public function deleteByDataset($datasetId) {
        $stmt = $this->pdo->prepare('DELETE FROM dataset_metadata WHERE dataset_id = ?');
        return $stmt->execute([intval($datasetId)]);
    }
}
