
<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user']['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    die('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

// Admin tidak boleh menghapus akun sendiri
if ((int)$id === (int)$_SESSION['user']['id']) {
    header('Location: index.php?error=self_delete');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT username
        FROM users
        WHERE id = ?
    ");
    $stmt->execute([$id]);

    $targetUser = $stmt->fetch();

    if (!$targetUser) {
        $pdo->rollBack();
        header('Location: index.php?error=not_found');
        exit;
    }

    $delete = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $delete->execute([$id]);

    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Hapus Pengguna',
        'Menghapus pengguna ' . $targetUser['username']
    ]);

    $pdo->commit();

    header('Location: index.php?success=deleted');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    header('Location: index.php?error=delete_failed');
    exit;
}
