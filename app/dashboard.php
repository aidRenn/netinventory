<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

// Informasi pengguna yang sedang login
$user = $_SESSION['user'];

// Mengambil jumlah seluruh perangkat
$totalDevices = $pdo->query("
    SELECT COUNT(*) FROM devices
")->fetchColumn();

// Mengambil jumlah perangkat aktif
$totalActive = $pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Aktif'
")->fetchColumn();

// Mengambil jumlah perangkat maintenance
$totalMaintenance = $pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Maintenance'
")->fetchColumn();

// Mengambil jumlah perangkat tidak aktif
$totalInactive = $pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Tidak Aktif'
")->fetchColumn();

// Mengambil lima perangkat terbaru
$recentDevices = $pdo->query("
    SELECT *
    FROM devices
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

// Mengambil lima aktivitas terbaru
$recentActivities = $pdo->query("
    SELECT
        activity_logs.*,
        users.nama AS nama_user
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
    ORDER BY activity_logs.created_at DESC
    LIMIT 5
")->fetchAll();

// Fungsi untuk mengamankan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - NetInventory</title>

    <link rel="stylesheet" href="../assets/css/style.css">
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

                <a href="dashboard.php" class="menu-item active">
                    <span class="menu-icon">▦</span>
                    <span>Dashboard</span>
                </a>

                <a href="devices/index.php" class="menu-item">
                    <span class="menu-icon">▣</span>
                    <span>Data Perangkat</span>
                </a>

                <?php if ($user['role'] === 'Admin'): ?>
                    <a href="users/index.php" class="menu-item">
                        <span class="menu-icon">♙</span>
                        <span>Manajemen Pengguna</span>
                    </a>
                <?php endif; ?>

                <a href="logs/index.php" class="menu-item">
                    <span class="menu-icon">◷</span>
                    <span>Log Aktivitas</span>
                </a>

            </div>

            <div class="sidebar-bottom">
                <div class="sidebar-user">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                    </div>

                    <div class="sidebar-user-info">
                        <strong><?= e($user['nama']) ?></strong>
                        <span><?= e($user['role']) ?></span>
                    </div>
                </div>

                <a href="auth/logout.php" class="logout-link">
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
                    <h1>Dashboard</h1>
                    <p>Ringkasan informasi inventory perangkat jaringan.</p>
                </div>

                <div class="topbar-user">
                    <div class="topbar-user-info">
                        <strong><?= e($user['nama']) ?></strong>
                        <span><?= e($user['role']) ?></span>
                    </div>

                    <div class="user-avatar">
                        <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                    </div>
                </div>

            </header>


            <!-- CONTENT -->
            <section class="dashboard-content">

                <div class="welcome-section">
                    <div>
                        <h2>Selamat datang, <?= e($user['nama']) ?>!</h2>

                        <p>
                            Berikut adalah ringkasan data perangkat jaringan
                            yang terdaftar di NetInventory.
                        </p>
                    </div>

                    <div class="welcome-date">
                        <?= date('d F Y') ?>
                    </div>
                </div>


                <!-- STATISTIK PERANGKAT -->
                <div class="stats-grid">

                    <div class="stat-card">
                        <div class="stat-info">
                            <p>Total Perangkat</p>
                            <h3><?= number_format($totalDevices) ?></h3>
                            <span>Seluruh perangkat terdaftar</span>
                        </div>

                        <div class="stat-icon total-icon">▣</div>
                    </div>


                    <div class="stat-card">
                        <div class="stat-info">
                            <p>Perangkat Aktif</p>
                            <h3><?= number_format($totalActive) ?></h3>
                            <span>Perangkat beroperasi</span>
                        </div>

                        <div class="stat-icon active-icon">✓</div>
                    </div>


                    <div class="stat-card">
                        <div class="stat-info">
                            <p>Maintenance</p>
                            <h3><?= number_format($totalMaintenance) ?></h3>
                            <span>Perangkat dalam perawatan</span>
                        </div>

                        <div class="stat-icon maintenance-icon">⚙</div>
                    </div>


                    <div class="stat-card">
                        <div class="stat-info">
                            <p>Tidak Aktif</p>
                            <h3><?= number_format($totalInactive) ?></h3>
                            <span>Perangkat tidak beroperasi</span>
                        </div>

                        <div class="stat-icon inactive-icon">!</div>
                    </div>

                </div>


                <!-- TABEL PERANGKAT TERBARU -->
                <div class="content-card">

                    <div class="card-heading">
                        <div>
                            <h3>Perangkat Terbaru</h3>
                            <p>Lima perangkat yang terakhir ditambahkan.</p>
                        </div>

                        <a href="devices/index.php" class="view-all">
                            Lihat Semua →
                        </a>
                    </div>


                    <div class="table-responsive">

                        <table class="dashboard-table">

                            <thead>
                                <tr>
                                    <th>Nama Perangkat</th>
                                    <th>Jenis</th>
                                    <th>Merek</th>
                                    <th>IP Address</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($recentDevices) > 0): ?>

                                    <?php foreach ($recentDevices as $device): ?>

                                        <tr>
                                            <td>
                                                <strong>
                                                    <?= e($device['nama_perangkat']) ?>
                                                </strong>
                                            </td>

                                            <td><?= e($device['jenis']) ?></td>

                                            <td><?= e($device['merek']) ?></td>

                                            <td>
                                                <?= e($device['ip_address'] ?: '-') ?>
                                            </td>

                                            <td><?= e($device['lokasi']) ?></td>

                                            <td>
                                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $device['status'])) ?>">
                                                    <?= e($device['status']) ?>
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="empty-state">
                                            Belum ada data perangkat.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>


                <!-- AKTIVITAS TERBARU -->
                <div class="content-card activity-card">

                    <div class="card-heading">
                        <div>
                            <h3>Aktivitas Terbaru</h3>
                            <p>Riwayat aktivitas pengguna di dalam sistem.</p>
                        </div>

                        <a href="logs/index.php" class="view-all">
                            Lihat Semua →
                        </a>
                    </div>


                    <div class="activity-list">

                        <?php if (count($recentActivities) > 0): ?>

                            <?php foreach ($recentActivities as $activity): ?>

                                <div class="activity-item">

                                    <div class="activity-indicator"></div>

                                    <div class="activity-details">

                                        <strong>
                                            <?= e($activity['nama_user'] ?? 'Pengguna tidak diketahui') ?>
                                        </strong>

                                        <p>
                                            <?= e($activity['description']) ?>
                                        </p>

                                        <span>
                                            <?= e($activity['activity']) ?>
                                            ·
                                            <?= date('d/m/Y H:i', strtotime($activity['created_at'])) ?>
                                        </span>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="empty-state">
                                Belum ada aktivitas yang tercatat.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>


            <footer class="dashboard-footer">
                &copy; <?= date('Y') ?> NetInventory. All rights reserved.
            </footer>

        </main>

    </div>

</body>

</html>