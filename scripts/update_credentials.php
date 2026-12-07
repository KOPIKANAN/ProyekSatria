<?php
require_once __DIR__ . '/../config/config.php';

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $sqlFile = __DIR__ . '/../database/update_credentials.sql';
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        echo "Failed to read SQL file\n";
        exit(1);
    }

    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)));
    foreach ($statements as $statement) {
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    $stmt = $pdo->query('SELECT id, name, email, role FROM users ORDER BY id');
    $users = $stmt->fetchAll();

    echo "Credentials updated successfully\n";
    foreach ($users as $user) {
        echo '[' . $user['id'] . '] ' . $user['name'] . ' | ' . $user['email'] . ' | ' . $user['role'] . "\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
