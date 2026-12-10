
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$userNama = $_SESSION['user']['nama'];

try {
    // Catat aktivitas logout
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs
        (user_id, activity, description)
        VALUES (:user_id, :activity, :description)
    ");

    $stmt->execute([
        'user_id' => $userId,
        'activity' => 'Logout',
        'description' => $userNama . ' telah logout dari sistem.'
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
}

// Hapus seluruh data session
$_SESSION = [];

// Hapus cookie session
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

// Hancurkan session
session_destroy();

// Kembali ke halaman login
header('Location: login.php');
exit;
