<?php
class SicakabDropdownItem
{
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    private $levelLabels = [
        1 => 'Bagian',
        2 => 'Sub Bagian',
        3 => 'Program / Kegiatan / Sub Kegiatan',
        4 => 'Indikator Kinerja',
    ];

    public function levelLabel($level)
    {
        return $this->levelLabels[intval($level)] ?? 'Item';
    }

    
    public function find($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_dropdown_items WHERE id = ?');
        $stmt->execute([intval($id)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByKey($key, $level = 1)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_dropdown_items WHERE item_key = ? AND level = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$key, $level]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    
    public function breadcrumb($id)
    {
        $trail = [];
        $current = $this->find($id);
        $guard = 0;
        while ($current && $guard < 10) {
            array_unshift($trail, $current);
            if (empty($current['parent_id'])) break;
            $current = $this->find($current['parent_id']);
            $guard++;
        }
        return $trail;
    }

    
    public function children($parentId)
    {
        if ($parentId === null) {
            $stmt = $this->pdo->prepare('SELECT * FROM sicakab_dropdown_items WHERE parent_id IS NULL ORDER BY sort_order ASC, id ASC');
            $stmt->execute();
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM sicakab_dropdown_items WHERE parent_id = ? ORDER BY sort_order ASC, id ASC');
            $stmt->execute([intval($parentId)]);
        }
        return $stmt->fetchAll();
    }

    
    
    
    public function childLevelFor($parent)
    {
        if (!$parent) return 1; 
        $level = intval($parent['level']);
        if ($level === 1) {
            $existing = $this->children($parent['id']);
            if ($existing) return intval($existing[0]['level']);
            return null; 
        }
        if ($level === 2) return 3;
        if ($level === 3) return 4;
        return null; 
    }

    public function create($level, $parentId, $label, $itemKey = null, $sortOrder = null)
    {
        if ($sortOrder === null) {
            $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM sicakab_dropdown_items WHERE ' . ($parentId === null ? 'parent_id IS NULL' : 'parent_id = ?'));
            $stmt->execute($parentId === null ? [] : [intval($parentId)]);
            $sortOrder = intval($stmt->fetchColumn());
        }
        $stmt = $this->pdo->prepare('INSERT INTO sicakab_dropdown_items (level, parent_id, item_key, label, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([intval($level), $parentId === null ? null : intval($parentId), $itemKey, trim($label), $sortOrder]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $label, $sortOrder = null)
    {
        if ($sortOrder === null) {
            $stmt = $this->pdo->prepare('UPDATE sicakab_dropdown_items SET label = ? WHERE id = ?');
            $stmt->execute([trim($label), intval($id)]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE sicakab_dropdown_items SET label = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([trim($label), intval($sortOrder), intval($id)]);
        }
    }

    
    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM sicakab_dropdown_items WHERE id = ?');
        $stmt->execute([intval($id)]);
    }

    public function countChildren($id)
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM sicakab_dropdown_items WHERE parent_id = ?');
        $stmt->execute([intval($id)]);
        return intval($stmt->fetchColumn());
    }

    
    
    
    public function buildTree()
    {
        $stmt = $this->pdo->query('SELECT id, level, parent_id, label FROM sicakab_dropdown_items WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        $rows = $stmt->fetchAll();

        $byParent = [];
        foreach ($rows as $row) {
            $key = $row['parent_id'] === null ? 'root' : $row['parent_id'];
            $byParent[$key][] = $row;
        }

        $buildLevel4 = function ($parentId) use ($byParent) {
            $out = [];
            foreach ($byParent[$parentId] ?? [] as $row) {
                $out[$row['id']] = $row['label'];
            }
            return $out;
        };

        $buildLevel3 = function ($parentId) use ($byParent, $buildLevel4) {
            $out = [];
            foreach ($byParent[$parentId] ?? [] as $row) {
                $out[$row['id']] = [
                    'label' => $row['label'],
                    'children' => $buildLevel4($row['id']),
                ];
            }
            return $out;
        };

        $buildLevel2 = function ($parentId) use ($byParent, $buildLevel3) {
            $out = [];
            foreach ($byParent[$parentId] ?? [] as $row) {
                $out[$row['id']] = [
                    'label' => $row['label'],
                    'children' => $buildLevel3($row['id']),
                ];
            }
            return $out;
        };

        $tree = [];
        foreach ($byParent['root'] ?? [] as $l1) {
            $childRows = $byParent[$l1['id']] ?? [];
            $hasSubBagian = !empty($childRows) && intval($childRows[0]['level']) === 2;
            $tree[$l1['id']] = [
                'label' => $l1['label'],
                'hasSubBagian' => $hasSubBagian,
                'children' => $hasSubBagian ? $buildLevel2($l1['id']) : $buildLevel3($l1['id']),
            ];
        }
        return $tree;
    }
}
