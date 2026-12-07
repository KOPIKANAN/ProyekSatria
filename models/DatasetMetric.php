<?php



class DatasetMetric
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    
    
    public function getByDataset($datasetId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM dataset_metrics WHERE dataset_id = ? ORDER BY id ASC');
        $stmt->execute([$datasetId]);
        return $stmt->fetchAll();
    }

    
    
    
    
    public function saveForDataset($datasetId, array $pairs)
    {
        $del = $this->pdo->prepare('DELETE FROM dataset_metrics WHERE dataset_id = ?');
        $del->execute([$datasetId]);
        if (!$pairs) return;
        $stmt = $this->pdo->prepare('INSERT INTO dataset_metrics (dataset_id, metric_type, metric_value) VALUES (?, ?, ?)');
        foreach ($pairs as $p) {
            $stmt->execute([$datasetId, $p['metric_type'], $p['metric_value']]);
        }
    }

    
    
    
    public function sumByType($metricType)
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(metric_value), 0) AS total FROM dataset_metrics WHERE metric_type = ?');
        $stmt->execute([$metricType]);
        $row = $stmt->fetch();
        return intval($row['total'] ?? 0);
    }

    
    
    
    
    public function availableYears()
    {
        $sql = 'SELECT DISTINCT d.year AS year
                FROM dataset_metrics dm
                INNER JOIN datasets d ON d.id = dm.dataset_id
                WHERE d.year IS NOT NULL AND d.year > 0
                ORDER BY d.year DESC';
        $stmt = $this->pdo->query($sql);
        return array_map('intval', array_column($stmt->fetchAll(), 'year'));
    }

    
    
    
    
    public function sumByTypeYear($metricType, $year)
    {
        $sql = 'SELECT COUNT(*) AS cnt, COALESCE(SUM(dm.metric_value), 0) AS total
                FROM dataset_metrics dm
                INNER JOIN datasets d ON d.id = dm.dataset_id
                WHERE dm.metric_type = ? AND d.year = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$metricType, $year]);
        $row = $stmt->fetch();
        if (!$row || intval($row['cnt']) === 0) {
            return null;
        }
        return intval($row['total']);
    }

    
    
    
    
    
    
    
    public function seriesByType($metricType)
    {
        $sql = 'SELECT d.year AS year, COALESCE(SUM(dm.metric_value), 0) AS total
                FROM dataset_metrics dm
                INNER JOIN datasets d ON d.id = dm.dataset_id
                WHERE dm.metric_type = ? AND d.year IS NOT NULL AND d.year > 0
                GROUP BY d.year
                ORDER BY d.year ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$metricType]);
        $byYear = [];
        foreach ($stmt->fetchAll() as $row) {
            $byYear[intval($row['year'])] = intval($row['total']);
        }
        $anchorYear = !empty($byYear) ? min(array_keys($byYear)) : intval(date('Y'));
        for ($i = 1; $i <= 3; $i++) {
            $y = $anchorYear - $i;
            if (!array_key_exists($y, $byYear)) {
                $byYear[$y] = 0;
            }
        }
        ksort($byYear);
        return ['labels' => array_keys($byYear), 'data' => array_values($byYear)];
    }

    
    
    
    
    
    
    
    
    
    
    public function seriesByBidang($metricType)
    {
        $allowed = ['Invensi Inovasi', 'Litbangjirap', 'Sekretariat'];
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $sql = "SELECT d.category AS bidang, COALESCE(SUM(dm.metric_value), 0) AS total
                FROM datasets d
                INNER JOIN dataset_metrics dm ON dm.dataset_id = d.id
                WHERE dm.metric_type = ? AND d.category IN ($placeholders)
                GROUP BY d.category";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$metricType], $allowed));
        $totals = array_fill_keys($allowed, 0);
        foreach ($stmt->fetchAll() as $row) {
            if (array_key_exists($row['bidang'], $totals)) {
                $totals[$row['bidang']] = intval($row['total']);
            }
        }
        return ['labels' => array_keys($totals), 'data' => array_values($totals)];
    }
}
