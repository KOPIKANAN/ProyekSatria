<?php
class Log {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    public function create($user_id, $action, $details = '') {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
            return $stmt->execute([$user_id, $action, $details]);
        } catch (PDOException $e) {
            // user_id sudah tidak valid (mis. akun terkait sudah terhapus / sesi basi).
            // Simpan log tanpa referensi user, jangan sampai menggagalkan aksi utama.
            try {
                $stmt = $this->pdo->prepare('INSERT INTO logs (user_id, action, details, created_at) VALUES (NULL, ?, ?, NOW())');
                return $stmt->execute([$action, $details]);
            } catch (PDOException $e2) {
                error_log('Log::create gagal total: ' . $e2->getMessage());
                return false;
            }
        }
    }
    public function recent($limit = 100) {
        $stmt = $this->pdo->prepare('SELECT l.id, l.action, l.details, l.created_at, u.name AS user_name FROM logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT ?');
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    
    public function latestNoteForDataset($datasetId, $actions) {
        $datasetId = intval($datasetId);
        if ($datasetId <= 0 || empty($actions)) return '';
        $placeholders = implode(',', array_fill(0, count($actions), '?'));
        $sql = "SELECT details FROM logs WHERE action IN ($placeholders) AND details LIKE ? ORDER BY id DESC LIMIT 1";
        $params = $actions;
        $params[] = "dataset:$datasetId\n%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) return '';
        $details = (string)($row['details'] ?? '');
        $prefix = "dataset:$datasetId\n";
        return strpos($details, $prefix) === 0 ? trim(substr($details, strlen($prefix))) : '';
    }
    public function recentExcept($excludedActions, $limit = 100) {
        if (empty($excludedActions)) return $this->recent($limit);
        $placeholders = implode(',', array_fill(0, count($excludedActions), '?'));
        $sql = "SELECT l.id, l.action, l.details, l.created_at, u.name AS user_name
                FROM logs l LEFT JOIN users u ON u.id = l.user_id
                WHERE l.action NOT IN ($placeholders)
                ORDER BY l.id DESC LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $i = 1;
        foreach ($excludedActions as $a) {
            $stmt->bindValue($i++, $a, PDO::PARAM_STR);
        }
        $stmt->bindValue($i, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function recentByActions($actions, $limit = 100) {
        if (empty($actions)) return [];
        $placeholders = implode(',', array_fill(0, count($actions), '?'));
        $sql = "SELECT l.id, l.action, l.details, l.created_at, u.name AS user_name
                FROM logs l LEFT JOIN users u ON u.id = l.user_id
                WHERE l.action IN ($placeholders)
                ORDER BY l.id DESC LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $i = 1;
        foreach ($actions as $a) {
            $stmt->bindValue($i++, $a, PDO::PARAM_STR);
        }
        $stmt->bindValue($i, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}