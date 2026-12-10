
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

try {

    // Ambil nama perangkat sebelum dihapus
    $stmt = $pdo->prepare("
        SELECT nama_perangkat
        FROM devices
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    $device = $stmt->fetch();

    if (!$device) {
        header('Location: index.php');
        exit;
    }

    // Hapus perangkat
    $delete = $pdo->prepare("
        DELETE FROM devices
        WHERE id = ?
    ");

    $delete->execute([$id]);

    // Catat aktivitas penghapusan
    $log = $pdo->prepare("
        INSERT INTO activity_logs
        (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Hapus Perangkat',
        $_SESSION['user']['nama'] . ' menghapus perangkat ' . $device['nama_perangkat'] . '.'
    ]);

    header('Location: index.php?success=deleted');
    exit;
} catch (PDOException $e) {

    error_log($e->getMessage());

    header('Location: index.php?error=failed');
    exit;
}
