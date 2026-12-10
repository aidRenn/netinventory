
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$nama = trim($_POST['nama_perangkat'] ?? '');
$jenis = trim($_POST['jenis'] ?? '');
$merek = trim($_POST['merek'] ?? '');
$ip = trim($_POST['ip_address'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');
$status = trim($_POST['status'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

$allowedTypes = [
    'Router',
    'Switch',
    'Access Point',
    'Modem',
    'Server'
];

$allowedStatuses = [
    'Aktif',
    'Maintenance',
    'Tidak Aktif'
];

if (
    !$id ||
    $nama === '' ||
    !in_array($jenis, $allowedTypes, true) ||
    $merek === '' ||
    $lokasi === '' ||
    !in_array($status, $allowedStatuses, true)
) {
    header('Location: index.php?error=invalid');
    exit;
}

if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) === false) {
    header('Location: edit.php?id=' . $id . '&error=invalid_ip');
    exit;
}

try {

    // Pastikan perangkat tersedia
    $check = $pdo->prepare("
        SELECT id
        FROM devices
        WHERE id = ?
    ");

    $check->execute([$id]);

    if (!$check->fetch()) {
        header('Location: index.php');
        exit;
    }

    // Update perangkat
    $stmt = $pdo->prepare("
        UPDATE devices SET

            nama_perangkat = :nama,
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
        'id' => $id
    ]);

    // Catat aktivitas
    $log = $pdo->prepare("
        INSERT INTO activity_logs
        (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Edit Perangkat',
        $_SESSION['user']['nama'] . ' memperbarui perangkat ' . $nama . '.'
    ]);

    header('Location: index.php?success=updated');
    exit;
} catch (PDOException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        header('Location: edit.php?id=' . $id . '&error=duplicate_ip');
        exit;
    }

    header('Location: edit.php?id=' . $id . '&error=failed');
    exit;
}
