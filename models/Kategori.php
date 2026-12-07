<?php
class Kategori {
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }
    public function all() {
        $allowed = ['Invensi Inovasi', 'Litbangjirap', 'Sekretariat'];
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $stmt = $this->pdo->prepare('SELECT id, nama_kategori, deskripsi FROM kategori_dataset WHERE nama_kategori IN (' . $placeholders . ') ORDER BY FIELD(nama_kategori, ?, ?, ?)');
        $stmt->execute([$allowed[0], $allowed[1], $allowed[2], $allowed[0], $allowed[1], $allowed[2]]);
        return $stmt->fetchAll();
    }
    public function findByName($name) {
        $stmt = $this->pdo->prepare('SELECT id FROM kategori_dataset WHERE nama_kategori = ? LIMIT 1');
        $stmt->execute([$name]);
        return $stmt->fetch();
    }
    public function find($id) {
        $stmt = $this->pdo->prepare('SELECT id, nama_kategori, deskripsi FROM kategori_dataset WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function create($name, $desc='') {
        $stmt = $this->pdo->prepare('INSERT INTO kategori_dataset (nama_kategori, deskripsi) VALUES (?, ?)');
        $stmt->execute([$name, $desc]);
        return $this->pdo->lastInsertId();
    }
}
