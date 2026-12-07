<?php
class AuthController extends BaseController
{
    public function loginForm()
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) AS c FROM users');
        $row = $stmt->fetch();
        if (intval($row['c']) === 0) {
            return $this->render('auth/setup');
        }
        return $this->render('auth/login');
    }
    public function login()
    {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $userModel = new User($this->pdo);
        $user = $userModel->findByEmail($email);
        $passwordMatch = false;
        if ($user) {
            if (isLegacyPasswordHash($user['password'])) {
                // Dukungan sementara untuk akun lama yang masih pakai hash satu-arah,
                // sampai passwordnya di-reset oleh admin lewat menu Manajemen User.
                $passwordMatch = password_verify($password, $user['password']);
            } else {
                $stored = decryptPassword($user['password']);
                $passwordMatch = ($stored !== null && hash_equals($stored, $password));
            }
        }
        if ($user && $passwordMatch) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'role' => $user['role'], 'divisi' => $user['divisi'] ?? null];
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'login', $email);
            header('Location: index.php?route=dashboard');
            exit;
        }
        header('Location: index.php?route=login&error=1');
        exit;
    }
    public function setup()
    {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPassword = $_POST['password'] ?? '';
        $password = encryptPassword($rawPassword);
        if ($name && $email && $rawPassword) {
            $model = new User($this->pdo);
            $model->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'super_admin']);
            header('Location: index.php?route=login');
            exit;
        }
        echo $this->render('auth/setup');
    }
    public function logout()
    {
        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $log->create($_SESSION['user']['id'], 'logout', '');
        }
        session_destroy();
        header('Location: index.php?route=home');
        exit;
    }
}
