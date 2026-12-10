
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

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

// Validasi input
if (
    $nama === '' ||
    !in_array($jenis, $allowedTypes, true) ||
    $merek === '' ||
    $lokasi === '' ||
    !in_array($status, $allowedStatuses, true)
) {
    header('Location: create.php?error=invalid');
    exit;
}

// Validasi IP Address jika diisi
if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) === false) {
    header('Location: index.php?error=invalid_ip');
    exit;
}

try {

    $stmt = $pdo->prepare("
        INSERT INTO devices
        (
            nama_perangkat,
            jenis,
            merek,
            ip_address,
            lokasi,
            status,
            keterangan
        )
        VALUES
        (
            :nama,
            :jenis,
            :merek,
            :ip,
            :lokasi,
            :status,
            :keterangan
        )
    ");

    $stmt->execute([
        'nama' => $nama,
        'jenis' => $jenis,
        'merek' => $merek,
        'ip' => $ip !== '' ? $ip : null,
        'lokasi' => $lokasi,
        'status' => $status,
        'keterangan' => $keterangan !== '' ? $keterangan : null
    ]);

    // Catat aktivitas
    $log = $pdo->prepare("
        INSERT INTO activity_logs
        (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Tambah Perangkat',
        $_SESSION['user']['nama'] . ' menambahkan perangkat ' . $nama . '.'
    ]);

    header('Location: index.php?success=created');
    exit;
} catch (PDOException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        header('Location: index.php?error=duplicate_ip');
        exit;
    }

    header('Location: create.php?error=failed');
    exit;
}
