<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
$email = isset($argv[1]) ? $argv[1] : '';
if (!$email) { echo "MISSING_EMAIL"; exit; }
$m = new User($pdo);
$u = $m->findByEmail($email);
if (!$u) { echo "NOT_FOUND"; exit; }
echo $u['email'] . '|' . trim(strtolower($u['role'])) . '|' . $u['name'];
