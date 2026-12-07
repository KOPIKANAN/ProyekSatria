<?php
class SicakabSatuan
{
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    // item_key yang tidak boleh dihapus karena dipakai sebagai fallback
    // default di kode (mis. saat $_POST['sicakabSatuanTarget'] kosong).
    private $reservedKeys = ['dokumen'];

    public function isReserved($itemKey)
    {
        return in_array($itemKey, $this->reservedKeys, true);
    }

    private function slugify($text)
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        return trim($slug, '_') ?: ('satuan_' . substr(md5(uniqid('', true)), 0, 6));
    }

    public function all()
    {
        return $this->pdo->query('SELECT * FROM sicakab_satuan ORDER BY sort_order ASC, id ASC')->fetchAll();
    }

    public function allActive()
    {
        return $this->pdo->query('SELECT * FROM sicakab_satuan WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    }

    public function find($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_satuan WHERE id = ?');
        $stmt->execute([intval($id)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByKey($key)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_satuan WHERE item_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Dipakai untuk validasi input: satuan harus ada & aktif, kalau tidak
    // ketemu/nonaktif maka kembalikan null supaya controller bisa fallback
    // ke default.
    public function findActiveByKey($key)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sicakab_satuan WHERE item_key = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create($label, $isPercen, $itemKeyInput = null)
    {
        $itemKey = $this->slugify($itemKeyInput !== null && $itemKeyInput !== '' ? $itemKeyInput : $label);
        // Pastikan item_key unik; kalau sudah ada, tambahkan suffix angka.
        $baseKey = $itemKey;
        $suffix = 2;
        while ($this->findByKey($itemKey)) {
            $itemKey = $baseKey . '_' . $suffix;
            $suffix++;
        }

        $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM sicakab_satuan');
        $stmt->execute();
        $sortOrder = intval($stmt->fetchColumn());

        $stmt = $this->pdo->prepare('INSERT INTO sicakab_satuan (item_key, label, is_percen, sort_order, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$itemKey, trim($label), $isPercen ? 1 : 0, $sortOrder]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $label, $isPercen)
    {
        $stmt = $this->pdo->prepare('UPDATE sicakab_satuan SET label = ?, is_percen = ? WHERE id = ?');
        $stmt->execute([trim($label), $isPercen ? 1 : 0, intval($id)]);
    }

    public function setActive($id, $isActive)
    {
        $stmt = $this->pdo->prepare('UPDATE sicakab_satuan SET is_active = ? WHERE id = ?');
        $stmt->execute([$isActive ? 1 : 0, intval($id)]);
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM sicakab_satuan WHERE id = ?');
        $stmt->execute([intval($id)]);
    }

    // Berapa banyak laporan/target yang masih memakai satuan ini (dicek dari
    // item_key, karena itulah yang tersimpan di sicakab_reports.satuan_target
    // & sicakab_targets.satuan_target).
    public function countUsage($itemKey)
    {
        $stmt = $this->pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM sicakab_reports WHERE satuan_target = ?) +
                    (SELECT COUNT(*) FROM sicakab_targets WHERE satuan_target = ?) AS total'
        );
        $stmt->execute([$itemKey, $itemKey]);
        return intval($stmt->fetchColumn());
    }

    // Suffix singkat yang ditampilkan di belakang angka target/realisasi,
    // mis. "5 laporan", "80%". Persen selalu memakai simbol "%" tanpa
    // spasi, satuan lain memakai label (huruf kecil) dengan spasi di depan.
    public function displaySuffix($item)
    {
        if (!$item) return ' dokumen';
        return intval($item['is_percen']) === 1 ? '%' : (' ' . strtolower($item['label']));
    }
}
