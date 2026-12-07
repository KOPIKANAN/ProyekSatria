<?php
class UserController extends BaseController
{
    public function index()
    {
        $model = new User($this->pdo);
        $users = $model->all();
        return $this->render('user/index', ['users' => $users]);
    }
    public function create()
    {
        return $this->render('user/create');
    }
    public function store()
    {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'publik');
        $divisi = trim($_POST['divisi'] ?? '');
        $divisi = ($role === 'produsen' && in_array($divisi, ['sekretariat', 'inovasi', 'litbang'], true)) ? $divisi : null;
        $password = encryptPassword($_POST['password'] ?? '');
        $model = new User($this->pdo);

        if ($model->findByEmail($email)) {
            header('Location: index.php?route=users&error_msg=' . rawurlencode('Email sudah terdaftar, gunakan email lain'));
            exit;
        }

        $created = $model->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role, 'divisi' => $divisi]);
        if (!$created) {
            header('Location: index.php?route=users&error_msg=' . rawurlencode('Gagal menambahkan user, email mungkin sudah dipakai'));
            exit;
        }

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'user_create', $email);
        }
        header('Location: index.php?route=users&ok=1&ok_msg=' . rawurlencode('User berhasil ditambahkan'));
        exit;
    }
    public function edit()
    {
        $id = intval($_GET['id'] ?? 0);
        $model = new User($this->pdo);
        $user = $model->find($id);
        $plainPassword = $model->getPlainPassword($id);
        return $this->render('user/edit', ['user' => $user, 'plainPassword' => $plainPassword]);
    }
    public function update()
    {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'publik');
        $divisi = trim($_POST['divisi'] ?? '');
        $divisi = ($role === 'produsen' && in_array($divisi, ['sekretariat', 'inovasi', 'litbang'], true)) ? $divisi : null;
        $model = new User($this->pdo);
        $model->update($id, ['name' => $name, 'email' => $email, 'role' => $role, 'divisi' => $divisi]);
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'user_update', (string)$id);
        }
        header('Location: index.php?route=users&ok=1&ok_msg=' . rawurlencode('User berhasil diupdate'));
        exit;
    }
    public function destroy()
    {
        $id = intval($_POST['id'] ?? 0);

        if (isset($_SESSION['user']['id']) && intval($_SESSION['user']['id']) === $id) {
            header('Location: index.php?route=users&error_msg=' . rawurlencode('Anda tidak dapat menghapus akun Anda sendiri saat sedang login'));
            exit;
        }

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'user_delete', (string)$id);
        }

        $model = new User($this->pdo);
        $model->delete($id);

        header('Location: index.php?route=users&ok=1&ok_msg=' . rawurlencode('User berhasil dihapus'));
        exit;
    }
    public function resetPassword()
    {
        $id = intval($_POST['id'] ?? 0);
        $rawPassword = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['password_confirm'] ?? '');
        $redirectBack = 'index.php?route=users&action=edit&id=' . $id;

        if ($id <= 0 || strlen($rawPassword) < 6) {
            header('Location: ' . $redirectBack . '&error_msg=' . rawurlencode('Password baru minimal 6 karakter'));
            exit;
        }
        if ($confirmPassword !== '' && $rawPassword !== $confirmPassword) {
            header('Location: ' . $redirectBack . '&error_msg=' . rawurlencode('Konfirmasi password tidak sama'));
            exit;
        }
        $password = encryptPassword($rawPassword);
        $model = new User($this->pdo);
        $model->resetPassword($id, $password);
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'user_reset_password', (string)$id);
        }
        header('Location: ' . $redirectBack . '&ok=1&ok_msg=' . rawurlencode('Password berhasil direset'));
        exit;
    }

}