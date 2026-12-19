<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
    header('Location: /netinventory/app/devices/create.php?error=invalid');
    exit;
}

if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) === false) {
    header('Location: /netinventory/app/devices/create.php?error=invalid_ip');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO devices (nama_perangkat, jenis, merek, ip_address, lokasi, status, keterangan)
        VALUES (:nama, :jenis, :merek, :ip, :lokasi, :status, :keterangan)
    ");

    $stmt->execute([
        'nama' => $nama,
        'jenis' => $jenis,
        'merek' => $merek,
        'ip' => $ip !== '' ? $ip : null,
        'lokasi' => $lokasi,
        'status' => $status,
        'keterangan' => $keterangan !== '' ? $keterangan : null,
    ]);

    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Tambah Perangkat',
        $_SESSION['user']['nama'] . ' menambahkan perangkat ' . $nama . '.',
    ]);

    $pdo->commit();

    header('Location: /netinventory/app/devices/index.php?success=created');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $errorCode = $e->getCode() === '23000' ? 'duplicate_ip' : 'failed';
    header('Location: /netinventory/app/devices/create.php?error=' . $errorCode);
    exit;
}
