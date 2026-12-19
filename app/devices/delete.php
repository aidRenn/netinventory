<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT nama_perangkat FROM devices WHERE id = ?");
    $stmt->execute([$id]);
    $device = $stmt->fetch();

    if (!$device) {
        $pdo->rollBack();
        header('Location: /netinventory/app/devices/index.php');
        exit;
    }

    $delete = $pdo->prepare("DELETE FROM devices WHERE id = ?");
    $delete->execute([$id]);

    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Hapus Perangkat',
        $_SESSION['user']['nama'] . ' menghapus perangkat ' . $device['nama_perangkat'] . '.',
    ]);

    $pdo->commit();

    header('Location: /netinventory/app/devices/index.php?success=deleted');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    header('Location: /netinventory/app/devices/index.php');
    exit;
}
