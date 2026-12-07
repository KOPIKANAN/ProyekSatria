<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
$model = new User($pdo);
$email = 'produsen@satria.local';
$existing = $model->findByEmail($email);
if ($existing) {
    echo "EXISTS";
    exit;
}
$name = 'Bidang Produsen Data';
$password = password_hash('123456', PASSWORD_DEFAULT);
$model->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'produsen_data']);
echo "CREATED";
