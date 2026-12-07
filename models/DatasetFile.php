<?php
class DatasetFile
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function getByDataset($datasetId)
    {
        $stmt = $this->pdo->prepare('SELECT id, dataset_id, file_path, created_at FROM dataset_files WHERE dataset_id = ? ORDER BY id DESC');
        $stmt->execute([intval($datasetId)]);
        return $stmt->fetchAll();
    }
    public function addMany($datasetId, $files)
    {
        if (!$files) return;
        $stmt = $this->pdo->prepare('INSERT INTO dataset_files (dataset_id, file_path, created_at) VALUES (?, ?, NOW())');
        foreach ($files as $f) {
            $f = trim((string)$f);
            if ($f === '') continue;
            $stmt->execute([intval($datasetId), $f]);
        }
    }
    public function find($id)
    {
        $stmt = $this->pdo->prepare('SELECT id, dataset_id, file_path, created_at FROM dataset_files WHERE id = ?');
        $stmt->execute([intval($id)]);
        return $stmt->fetch();
    }
    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM dataset_files WHERE id = ?');
        return $stmt->execute([intval($id)]);
    }
    public function deleteByDataset($datasetId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM dataset_files WHERE dataset_id = ?');
        return $stmt->execute([intval($datasetId)]);
    }
}
