<?php
class Revision
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function create($data)
    {
        $stmt = $this->pdo->prepare('INSERT INTO dataset_revisions (dataset_id, requested_by, note, deadline_at, status) VALUES (?, ?, ?, ?, ?)');
        return $stmt->execute([
            $data['dataset_id'],
            $data['requested_by'],
            $data['note'],
            $data['deadline_at'] ?? null,
            $data['status'] ?? 'not_revised_yet'
        ]);
    }
    public function find($id)
    {
        $stmt = $this->pdo->prepare('SELECT r.*, d.title AS dataset_title, u.name AS requestor_name FROM dataset_revisions r LEFT JOIN datasets d ON d.id = r.dataset_id LEFT JOIN users u ON u.id = r.requested_by WHERE r.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function getActiveByDataset($datasetId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM dataset_revisions WHERE dataset_id = ? AND status != ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$datasetId, 'approved']);
        return $stmt->fetch();
    }
    
    
    
    
    public function getActiveRevisions($userId, $allowedLingkup = null)
    {
        $sql = 'SELECT r.*, d.title AS dataset_title, d.category AS dataset_category, d.user_id AS dataset_owner_id,
                       u2.divisi AS dataset_owner_divisi, d.status AS dataset_status, u.name AS requestor_name
                FROM dataset_revisions r
                JOIN datasets d ON d.id = r.dataset_id
                LEFT JOIN users u ON u.id = r.requested_by
                LEFT JOIN users u2 ON u2.id = d.user_id
                WHERE r.status IN (?, ?)
                ORDER BY r.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['not_revised_yet', 'waiting_for_verification']);
        $rows = $stmt->fetchAll();
        return $this->filterByLingkup($rows, $allowedLingkup);
    }
    public function getRevisionHistory($userId, $allowedLingkup = null)
    {
        $sql = 'SELECT r.*, d.title AS dataset_title, d.category AS dataset_category, d.user_id AS dataset_owner_id,
                       u2.divisi AS dataset_owner_divisi, d.status AS dataset_status, u.name AS requestor_name
                FROM dataset_revisions r
                JOIN datasets d ON d.id = r.dataset_id
                LEFT JOIN users u ON u.id = r.requested_by
                LEFT JOIN users u2 ON u2.id = d.user_id
                WHERE r.status = ?
                ORDER BY r.updated_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['approved']);
        $rows = $stmt->fetchAll();
        return $this->filterByLingkup($rows, $allowedLingkup);
    }
    
    
    private function filterByLingkup($rows, $allowedLingkup)
    {
        if ($allowedLingkup === null) return $rows;
        $datasetModel = new Dataset($this->pdo);
        return array_values(array_filter($rows, function ($row) use ($datasetModel, $allowedLingkup) {
            $lingkup = $datasetModel->resolveLingkup($row['dataset_title'] ?? '', $row['dataset_category'] ?? '', $row['dataset_owner_divisi'] ?? null);
            return in_array($lingkup, $allowedLingkup, true);
        }));
    }
    public function approve($id)
    {
        $stmt = $this->pdo->prepare("UPDATE dataset_revisions SET status = 'approved', updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }
    public function submit($id)
    {
        $stmt = $this->pdo->prepare("UPDATE dataset_revisions SET status = 'waiting_for_verification', submitted_at = NOW(), updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
