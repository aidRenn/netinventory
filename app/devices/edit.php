<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Edit Perangkat';
$pageDescription = 'Perbarui informasi perangkat jaringan.';

$user = $_SESSION['user'];

// ==========================================
// VALIDASI ID PERANGKAT
// ==========================================
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

// ==========================================
// AMBIL DATA PERANGKAT
// ==========================================
$stmt = $pdo->prepare("
    SELECT *
    FROM devices
    WHERE id = :id
    LIMIT 1
");

$stmt->execute([
    'id' => $id
]);

$device = $stmt->fetch();

if (!$device) {
    header('Location: index.php');
    exit;
}

// ==========================================
// CSRF TOKEN
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// FUNGSI ESCAPE
// ==========================================
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ==========================================
// DAFTAR JENIS DAN STATUS
// ==========================================
$types = [
    'Router',
    'Switch',
    'Access Point',
    'Modem',
    'Server'
];

$statuses = [
    'Aktif',
    'Maintenance',
    'Tidak Aktif'
];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> - NetInventory</title>

    <link rel="stylesheet" href="/netinventory/assets/css/style.css">
</head>

<body class="dashboard-page">

    <div class="app-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-brand">
                <div class="brand-logo">NI</div>

                <div class="brand-info">
                    <h2>NetInventory</h2>
                    <span>Network Inventory System</span>
                </div>
            </div>

            <div class="sidebar-menu">

                <p class="menu-label">MENU UTAMA</p>

                <a href="/netinventory/app/dashboard.php" class="menu-item">
                    <span class="menu-icon">▦</span>
                    <span>Dashboard</span>
                </a>

                <a href="/netinventory/app/devices/index.php" class="menu-item active">
                    <span class="menu-icon">▣</span>
                    <span>Data Perangkat</span>
                </a>

                <?php if ($user['role'] === 'Admin'): ?>

                    <a href="/netinventory/app/users/index.php" class="menu-item">
                        <span class="menu-icon">♙</span>
                        <span>Manajemen Pengguna</span>
                    </a>

                <?php endif; ?>

                <a href="/netinventory/app/logs/index.php" class="menu-item">
                    <span class="menu-icon">◷</span>
                    <span>Log Aktivitas</span>
                </a>

            </div>

            <!-- SIDEBAR BOTTOM -->
            <div class="sidebar-bottom">

                <div class="sidebar-user">

                    <div class="user-avatar">
                        <?= e(strtoupper(substr($user['nama'], 0, 1))) ?>
                    </div>

                    <div class="sidebar-user-info">
                        <strong><?= e($user['nama']) ?></strong>
                        <span><?= e($user['role']) ?></span>
                    </div>

                </div>

                <a href="/netinventory/app/auth/logout.php" class="logout-link">
                    <span>↪</span>
                    Keluar
                </a>

            </div>

        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOPBAR -->
            <header class="topbar">

                <div>
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= e($pageDescription) ?></p>
                </div>

                <div class="topbar-user">

                    <div class="topbar-user-info">
                        <strong><?= e($user['nama']) ?></strong>
                        <span><?= e($user['role']) ?></span>
                    </div>

                    <div class="user-avatar">
                        <?= e(strtoupper(substr($user['nama'], 0, 1))) ?>
                    </div>

                </div>

            </header>

            <!-- CONTENT -->
            <section class="dashboard-content">

                <!-- JUDUL HALAMAN -->
                <div class="welcome-section">

                    <div>
                        <h2>Edit Data Perangkat</h2>

                        <p>
                            Perbarui informasi perangkat jaringan
                            yang sudah terdaftar di NetInventory.
                        </p>
                    </div>

                    <a href="/netinventory/app/devices/index.php" class="btn-secondary">
                        ← Kembali
                    </a>

                </div>

                <!-- FORM EDIT PERANGKAT -->
                <div class="content-card">

                    <div class="card-heading">

                        <div>
                            <h3>Informasi Perangkat</h3>

                            <p>
                                Ubah informasi perangkat sesuai dengan
                                kondisi terbaru.
                            </p>
                        </div>

                    </div>

                    <div class="device-form-container">

                        <form
                            action="/netinventory/app/devices/update.php"
                            method="POST">

                            <!-- ID PERANGKAT -->
                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$device['id'] ?>">

                            <!-- CSRF TOKEN -->
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_token']) ?>">

                            <div class="form-grid">

                                <!-- NAMA PERANGKAT -->
                                <div class="form-group">

                                    <label>
                                        Nama Perangkat <span>*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="nama_perangkat"
                                        value="<?= e($device['nama_perangkat']) ?>"
                                        maxlength="100"
                                        placeholder="Contoh: Router Utama Kantor"
                                        required>

                                </div>

                                <!-- JENIS PERANGKAT -->
                                <div class="form-group">

                                    <label>
                                        Jenis Perangkat <span>*</span>
                                    </label>

                                    <select name="jenis" required>

                                        <?php foreach ($types as $type): ?>

                                            <option
                                                value="<?= e($type) ?>"
                                                <?= $device['jenis'] === $type ? 'selected' : '' ?>>

                                                <?= e($type) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- MEREK -->
                                <div class="form-group">

                                    <label>
                                        Merek <span>*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="merek"
                                        value="<?= e($device['merek']) ?>"
                                        maxlength="100"
                                        placeholder="Contoh: MikroTik"
                                        required>

                                </div>

                                <!-- IP ADDRESS -->
                                <div class="form-group">

                                    <label>IP Address</label>

                                    <input
                                        type="text"
                                        name="ip_address"
                                        value="<?= e($device['ip_address']) ?>"
                                        maxlength="45"
                                        placeholder="Contoh: 192.168.1.1">

                                </div>

                                <!-- LOKASI -->
                                <div class="form-group">

                                    <label>
                                        Lokasi <span>*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="lokasi"
                                        value="<?= e($device['lokasi']) ?>"
                                        maxlength="150"
                                        placeholder="Contoh: Ruang Server"
                                        required>

                                </div>

                                <!-- STATUS -->
                                <div class="form-group">

                                    <label>
                                        Status <span>*</span>
                                    </label>

                                    <select name="status" required>

                                        <?php foreach ($statuses as $status): ?>

                                            <option
                                                value="<?= e($status) ?>"
                                                <?= $device['status'] === $status ? 'selected' : '' ?>>

                                                <?= e($status) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- KETERANGAN -->
                                <div class="form-group full-width">

                                    <label>Keterangan</label>

                                    <textarea
                                        name="keterangan"
                                        rows="4"
                                        placeholder="Tambahkan keterangan perangkat jika diperlukan..."><?= e($device['keterangan']) ?></textarea>

                                </div>

                            </div>

                            <!-- FORM ACTIONS -->
                            <div class="form-actions">

                                <a
                                    href="/netinventory/app/devices/index.php"
                                    class="btn-secondary">

                                    Batal

                                </a>

                                <button
                                    type="submit"
                                    class="btn-primary">

                                    Simpan Perubahan

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </section>

            <!-- FOOTER -->
            <footer class="dashboard-footer">
                &copy; <?= date('Y') ?> NetInventory. All rights reserved.
            </footer>

        </main>

    </div>

    <script src="/netinventory/assets/js/app.js"></script>

</body>

</html>