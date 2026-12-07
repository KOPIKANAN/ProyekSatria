<?php
class Deadline
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function all()
    {
        $stmt = $this->pdo->query("SELECT dl.*, d.title AS dataset_title, u.name AS creator_name
                                   FROM document_deadlines dl
                                   LEFT JOIN datasets d ON d.id = dl.dataset_id
                                   LEFT JOIN users u ON u.id = dl.created_by
                                   ORDER BY dl.deadline_at ASC, dl.id DESC");
        return $stmt->fetchAll();
    }
    
    public function create($namaEvent, $datasetId, $startAt, $deadlineAt, $createdBy)
    {
        $stmt = $this->pdo->prepare('INSERT INTO document_deadlines (nama_event, dataset_id, start_at, deadline_at, created_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        return $stmt->execute([$namaEvent, $datasetId, $startAt, $deadlineAt, $createdBy]);
    }
    public function update($id, $namaEvent, $datasetId, $startAt, $deadlineAt)
    {
        $stmt = $this->pdo->prepare('UPDATE document_deadlines SET nama_event = ?, dataset_id = ?, start_at = ?, deadline_at = ?, updated_at = NOW() WHERE id = ?');
        return $stmt->execute([$namaEvent, $datasetId, $startAt, $deadlineAt, $id]);
    }
    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM document_deadlines WHERE id = ?');
        return $stmt->execute([$id]);
    }
    
    
    
    
    
    public function notificationItems($role, $userId = null)
    {
        $role = strtolower(trim((string)$role));
        $sql = "SELECT dl.*, d.title AS dataset_title, d.user_id AS dataset_owner_id
                FROM document_deadlines dl
                LEFT JOIN datasets d ON d.id = dl.dataset_id
                WHERE dl.deadline_at >= NOW()
                  AND (dl.start_at IS NULL OR dl.start_at <= DATE_ADD(NOW(), INTERVAL 7 DAY))";
        $params = [];
        if (in_array($role, ['produsen_data', 'produsen']) && $userId) {
            $sql .= ' AND (dl.dataset_id IS NULL OR d.user_id = ?)';
            $params[] = $userId;
        } elseif (!in_array($role, ['verifikator', 'pimpinan'])) {
            return [];
        }
        $sql .= ' ORDER BY dl.deadline_at ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->buildNotification($row);
        }
        return $items;
    }
    public function unreadCount($role, $userId = null)
    {
        return count($this->notificationItems($role, $userId));
    }
    
    public static function formatTanggalIndo($raw)
    {
        static $bulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $ts = $raw ? strtotime($raw) : false;
        if (!$ts) return '-';
        return date('d', $ts) . ' ' . $bulan[intval(date('n', $ts))] . ' ' . date('Y H:i', $ts);
    }
    
    
    public static function formatRange($startRaw, $endRaw)
    {
        $endLabel = self::formatTanggalIndo($endRaw);
        if ($startRaw) {
            return self::formatTanggalIndo($startRaw) . ' - ' . $endLabel;
        }
        return 's.d. ' . $endLabel;
    }
    private function buildNotification($row)
    {
        $todayDay = strtotime(date('Y-m-d'));

        $endTs = strtotime($row['deadline_at']);
        $endDay = strtotime(date('Y-m-d', $endTs));
        $diffDaysEnd = intval(($endDay - $todayDay) / 86400);

        $startRaw = $row['start_at'] ?? null;
        $startTs = $startRaw ? strtotime($startRaw) : null;
        $diffDaysStart = null;
        if ($startTs) {
            $startDay = strtotime(date('Y-m-d', $startTs));
            $diffDaysStart = intval(($startDay - $todayDay) / 86400);
        }

        $datasetId = intval($row['dataset_id'] ?? 0);
        $namaEvent = trim((string)($row['nama_event'] ?? ''));
        if ($namaEvent === '') {
            $namaEvent = $datasetId > 0 ? (string)($row['dataset_title'] ?? 'Dokumen') : 'Berkas';
        }
        $rangeLabel = self::formatRange($startRaw, $row['deadline_at']);

        if ($diffDaysStart !== null && $diffDaysStart > 0) {
            
            $phase = 'upcoming';
            $message = 'Tenggat "' . $namaEvent . '" akan dimulai dalam ' . $diffDaysStart . ' hari (' . $rangeLabel . ').';
            $level = $diffDaysStart <= 3 ? 'warning' : 'info';
        } elseif ($diffDaysEnd < 0) {
            
            $phase = 'ended';
            $message = 'Tenggat "' . $namaEvent . '" telah berakhir.';
            $level = 'danger';
        } elseif ($diffDaysEnd === 0) {
            
            $phase = 'ongoing';
            $message = 'Tenggat "' . $namaEvent . '" berakhir hari ini.';
            $level = 'warning';
        } else {
            
            $phase = 'ongoing';
            $message = 'Tenggat "' . $namaEvent . '" sedang berlangsung, berakhir dalam ' . $diffDaysEnd . ' hari (' . $rangeLabel . ').';
            $level = $diffDaysEnd <= 3 ? 'warning' : 'info';
        }

        return [
            'deadline_id' => intval($row['id']),
            'dataset_id' => $datasetId,
            'dataset_title' => $namaEvent,
            'nama_event' => $namaEvent,
            'start_at' => $startRaw,
            'deadline_at' => $row['deadline_at'],
            'range_label' => $rangeLabel,
            'message' => $message,
            'level' => $level,
            'phase' => $phase,
            'days_left' => $diffDaysEnd,
            'days_to_start' => $diffDaysStart,
        ];
    }
}
