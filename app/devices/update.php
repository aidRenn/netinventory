<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

// Validasi CSRF
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

$allowedTypes = ['Router', 'Switch', 'Access Point', 'Modem', 'Server'];
$allowedStatuses = ['Aktif', 'Maintenance', 'Tidak Aktif'];

$nama = trim($_POST['nama_perangkat'] ?? '');
$jenis = trim($_POST['jenis'] ?? '');
$merek = trim($_POST['merek'] ?? '');
$ip = trim($_POST['ip_address'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');
$status = trim($_POST['status'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

if (
    $nama === '' ||
    !in_array($jenis, $allowedTypes, true) ||
    $merek === '' ||
    $lokasi === '' ||
    !in_array($status, $allowedStatuses, true) ||
    strlen($nama) > 100 ||
    strlen($merek) > 100 ||
    strlen($ip) > 45 ||
    strlen($lokasi) > 150
) {
    header('Location: /netinventory/app/devices/edit.php?id=' . $id . '&error=invalid');
    exit;
}

if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) === false) {
    header('Location: /netinventory/app/devices/edit.php?id=' . $id . '&error=invalid_ip');
    exit;
}

try {
    $pdo->beginTransaction();

    $check = $pdo->prepare("SELECT id FROM devices WHERE id = ?");
    $check->execute([$id]);

    if (!$check->fetch()) {
        $pdo->rollBack();
        header('Location: /netinventory/app/devices/index.php');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE devices
        SET nama_perangkat = :nama,
            jenis = :jenis,
            merek = :merek,
            ip_address = :ip,
            lokasi = :lokasi,
            status = :status,
            keterangan = :keterangan
        WHERE id = :id
    ");

    $stmt->execute([
        'nama' => $nama,
        'jenis' => $jenis,
        'merek' => $merek,
        'ip' => $ip !== '' ? $ip : null,
        'lokasi' => $lokasi,
        'status' => $status,
        'keterangan' => $keterangan !== '' ? $keterangan : null,
        'id' => $id,
    ]);

    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Edit Perangkat',
        $_SESSION['user']['nama'] . ' memperbarui perangkat ' . $nama . '.',
    ]);

    $pdo->commit();

    header('Location: /netinventory/app/devices/index.php?success=updated');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $errorCode = $e->getCode() === '23000' ? 'duplicate_ip' : 'failed';
    header('Location: /netinventory/app/devices/edit.php?id=' . $id . '&error=' . $errorCode);
    exit;
}
