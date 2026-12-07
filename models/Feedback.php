<?php
class Feedback
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function create($datasetId, $senderId, $recipientRole, $message, $divisi = null)
    {
        $stmt = $this->pdo->prepare('INSERT INTO feedbacks (dataset_id, sender_id, recipient_role, divisi, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        return $stmt->execute([$datasetId, $senderId, $recipientRole, $divisi, $message, 'belum_dibaca']);
    }
    public function receivedByRole($role, $userId = null, $q = '', $allowedLingkup = null, $userDivisi = null)
    {
        $role = $this->normalizeRole($role);
        $sql = "SELECT f.*, d.title AS dataset_title, d.category AS dataset_category, d.user_id AS dataset_owner_id,
                       u2.divisi AS dataset_owner_divisi, u.name AS sender_name
                FROM feedbacks f
                LEFT JOIN datasets d ON d.id = f.dataset_id
                LEFT JOIN users u ON u.id = f.sender_id
                LEFT JOIN users u2 ON u2.id = d.user_id
                WHERE f.recipient_role = ?";
        $params = [$role];
        if ($q !== '') {
            $sql .= ' AND (f.message LIKE ? OR d.title LIKE ? OR u.name LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        $sql .= ' ORDER BY f.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        if ($role === 'produsen_data' && $allowedLingkup !== null) {
            $rows = $stmt->fetchAll();
            $datasetModel = new Dataset($this->pdo);
            $userDivisi = $userDivisi !== null ? strtolower(trim((string)$userDivisi)) : null;
            return array_values(array_filter($rows, function ($row) use ($datasetModel, $allowedLingkup, $userDivisi) {
                // Feedback dengan tujuan divisi eksplisit hanya tampil untuk produsen di divisi tersebut.
                if (!empty($row['divisi'])) {
                    return $userDivisi !== null && $row['divisi'] === $userDivisi;
                }
                // Feedback lama tanpa divisi (sebelum perbaikan) tetap ditampilkan berdasarkan lingkup dataset.
                $lingkup = $datasetModel->resolveLingkup($row['dataset_title'] ?? '', $row['dataset_category'] ?? '', $row['dataset_owner_divisi'] ?? null);
                return in_array($lingkup, $allowedLingkup, true);
            }));
        }
        return $stmt->fetchAll();
    }
    public function sentByUser($userId, $q = '')
    {
        $sql = "SELECT f.*, d.title AS dataset_title, u.name AS sender_name
                FROM feedbacks f
                LEFT JOIN datasets d ON d.id = f.dataset_id
                LEFT JOIN users u ON u.id = f.sender_id
                WHERE f.sender_id = ?";
        $params = [$userId];
        if ($q !== '') {
            $sql .= ' AND (f.message LIKE ? OR d.title LIKE ? OR f.recipient_role LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        $sql .= ' ORDER BY f.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public function addResponse($feedbackId, $senderId, $message)
    {
        $stmt = $this->pdo->prepare('INSERT INTO feedback_responses (feedback_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())');
        return $stmt->execute([$feedbackId, $senderId, $message]);
    }
    public function getResponses($feedbackId)
    {
        $sql = "SELECT r.*, u.name AS sender_name, u.role AS sender_role
                FROM feedback_responses r
                LEFT JOIN users u ON u.id = r.sender_id
                WHERE r.feedback_id = ?
                ORDER BY r.created_at ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$feedbackId]);
        return $stmt->fetchAll();
    }
    
    
    public function findWithDataset($id)
    {
        $sql = "SELECT f.*, d.id AS dataset_id_fk, d.title AS dataset_title, d.category AS dataset_category,
                       d.user_id AS dataset_user_id, u.divisi AS dataset_owner_divisi
                FROM feedbacks f
                LEFT JOIN datasets d ON d.id = f.dataset_id
                LEFT JOIN users u ON u.id = d.user_id
                WHERE f.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function reply($id, $userId, $replyMessage)
    {
        $sql = "UPDATE feedbacks f
                SET f.reply_message = ?, f.reply_by = ?, f.reply_at = NOW()
                WHERE f.id = ? AND f.recipient_role = 'produsen_data' AND f.reply_message IS NULL";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$replyMessage, $userId, $id]);
    }
    public function markRead($id, $role, $userId = null)
    {
        $role = $this->normalizeRole($role);
        $sql = "UPDATE feedbacks f
                SET f.status = 'sudah_dibaca', f.read_at = NOW()
                WHERE f.id = ? AND f.recipient_role = ?";
        $params = [$id, $role];
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    public function unreadCount($role, $userId = null, $allowedLingkup = null, $userDivisi = null)
    {
        $role = $this->normalizeRole($role);
        if ($role === 'produsen_data' && $allowedLingkup !== null) {
            $rows = $this->receivedByRole($role, $userId, '', $allowedLingkup, $userDivisi);
            return count(array_filter($rows, function ($r) {
                return ($r['status'] ?? '') === 'belum_dibaca';
            }));
        }
        $sql = "SELECT COUNT(*) AS total
                FROM feedbacks f
                LEFT JOIN datasets d ON d.id = f.dataset_id
                WHERE f.recipient_role = ? AND f.status = 'belum_dibaca'";
        $params = [$role];
        if ($role === 'produsen_data' && $userId) {
            $sql .= ' AND d.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return intval($row['total'] ?? 0);
    }
    public function unreadResponseCount($senderId)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM feedback_responses r
                JOIN feedbacks f ON f.id = r.feedback_id
                WHERE f.sender_id = ? AND r.sender_id != ? AND r.read_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$senderId, $senderId]);
        $row = $stmt->fetch();
        return intval($row['total'] ?? 0);
    }
    public function markResponseRead($feedbackId, $userId)
    {
        $sql = "UPDATE feedback_responses r
                JOIN feedbacks f ON f.id = r.feedback_id
                SET r.read_at = NOW()
                WHERE r.feedback_id = ? AND f.sender_id = ? AND r.sender_id != ? AND r.read_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$feedbackId, $userId, $userId]);
    }
    public function normalizeRole($role)
    {
        $role = strtolower(trim((string)$role));
        if ($role === 'admin' || $role === 'super_admin') return 'super_admin';
        if ($role === 'produsen') return 'produsen_data';
        return $role;
    }
}
