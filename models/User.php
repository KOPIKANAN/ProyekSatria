<?php
class User {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    public function findByEmail($email) {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password, role, divisi FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    public function all() {
        $stmt = $this->pdo->query('SELECT id, name, email, role, divisi, created_at FROM users ORDER BY id DESC');
        return $stmt->fetchAll();
    }
    public function find($id) {
        $stmt = $this->pdo->prepare('SELECT id, name, email, role, divisi FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function create($data) {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO users (name, email, password, role, divisi) VALUES (?, ?, ?, ?, ?)');
            return $stmt->execute([$data['name'], $data['email'], $data['password'], $data['role'], $data['divisi'] ?? null]);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                
                return false;
            }
            throw $e;
        }
    }
    public function update($id, $data) {
        $stmt = $this->pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, divisi = ? WHERE id = ?');
        return $stmt->execute([$data['name'], $data['email'], $data['role'], $data['divisi'] ?? null, $id]);
    }
    public function delete($id) {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        return $stmt->execute([$id]);
    }
    public function resetPassword($id, $password) {
        $stmt = $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([$password, $id]);
    }
    public function findWithPassword($id) {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password, role, divisi FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    // Khusus dipakai admin untuk melihat password user apa adanya (didekripsi).
    // Jika password masih tersimpan dalam format hash lama (tidak reversibel),
    // kembalikan null agar admin tahu harus reset password user tersebut.
    public function getPlainPassword($id) {
        $row = $this->findWithPassword($id);
        if (!$row) return null;
        if (isLegacyPasswordHash($row['password'])) return null;
        return decryptPassword($row['password']);
    }
    
    
    public function getIdsByDivisi($divisi) {
        $divisi = trim((string)$divisi);
        if ($divisi === '') return [];
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE role = 'produsen' AND divisi = ?");
        $stmt->execute([$divisi]);
        return array_map('intval', array_column($stmt->fetchAll(), 'id'));
    }
}