<?php
class BaseController
{
    protected $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    protected function render($view, $data = [])
    {
        extract($data);
        ob_start();
        $useAdmin = (strpos($view, 'admin/') === 0)
            || (strpos($view, 'dataset/') === 0)
            || (strpos($view, 'user/') === 0)
            || (strpos($view, 'logs/') === 0)
            || (strpos($view, 'metadata/') === 0)
            || (strpos($view, 'catalog/') === 0)
            || (strpos($view, 'dashboard/') === 0)
            || (strpos($view, 'producer/') === 0)
            || (strpos($view, 'sicakab/') === 0);
        if ($useAdmin && isset($_SESSION['user'])) {
            include __DIR__ . '/../views/layouts/admin_header.php';
            include __DIR__ . '/../views/' . $view . '.php';
            include __DIR__ . '/../views/layouts/admin_footer.php';
        } elseif (strpos($view, 'auth/') === 0) {
            include __DIR__ . '/../views/layouts/auth_header.php';
            include __DIR__ . '/../views/' . $view . '.php';
            include __DIR__ . '/../views/layouts/auth_footer.php';
        } else {
            include __DIR__ . '/../views/layouts/header.php';
            include __DIR__ . '/../views/' . $view . '.php';
            include __DIR__ . '/../views/layouts/footer.php';
        }
        return ob_get_clean();
    }
}
