<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'];

try {
    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");
    $log->execute([
        $user['id'],
        'Logout',
        $user['nama'] . ' telah logout dari sistem.',
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: /netinventory/app/auth/login.php');
exit;
