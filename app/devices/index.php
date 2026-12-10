<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'];

// Mengambil seluruh data perangkat
$stmt = $pdo->query("
    SELECT *
    FROM devices
    ORDER BY created_at DESC
");

$devices = $stmt->fetchAll();

// Mengamankan output
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Perangkat - NetInventory</title>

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
                    <h1>Data Perangkat</h1>
                    <p>Kelola seluruh inventory perangkat jaringan.</p>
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

                <!-- Judul halaman -->
                <div class="welcome-section">

                    <div>
                        <h2>Daftar Perangkat</h2>

                        <p>
                            Kelola dan pantau seluruh perangkat jaringan
                            yang terdaftar di NetInventory.
                        </p>
                    </div>

                    <a href="/netinventory/app/devices/create.php" class="btn-primary">
                        + Tambah Perangkat
                    </a>

                </div>


                <!-- Notifikasi -->
                <?php if (isset($_GET['success'])): ?>

                    <div class="alert-success">

                        <?php
                        if ($_GET['success'] === 'created') {
                            echo 'Perangkat berhasil ditambahkan.';
                        } elseif ($_GET['success'] === 'updated') {
                            echo 'Data perangkat berhasil diperbarui.';
                        } elseif ($_GET['success'] === 'deleted') {
                            echo 'Perangkat berhasil dihapus.';
                        }
                        ?>

                    </div>

                <?php endif; ?>


                <?php if (isset($_GET['error'])): ?>

                    <div class="alert-danger">

                        <?php
                        if ($_GET['error'] === 'duplicate_ip') {
                            echo 'IP Address sudah digunakan perangkat lain.';
                        } elseif ($_GET['error'] === 'invalid_ip') {
                            echo 'Format IP Address tidak valid.';
                        } else {
                            echo 'Terjadi kesalahan. Silakan periksa kembali data.';
                        }
                        ?>

                    </div>

                <?php endif; ?>


                <!-- TABEL DATA PERANGKAT -->
                <div class="content-card">

                    <!-- Header kartu -->
                    <div class="card-heading">

                        <div>
                            <h3>Data Inventory</h3>

                            <p>
                                Total <?= number_format(count($devices)) ?>
                                perangkat terdaftar.
                            </p>
                        </div>

                        <!-- Pencarian -->
                        <div class="search-box">

                            <input
                                type="text"
                                id="deviceSearch"
                                placeholder="Cari perangkat..."
                                autocomplete="off">

                            <span>⌕</span>

                        </div>

                    </div>


                    <!-- Tabel -->
                    <div class="table-responsive">

                        <table class="dashboard-table device-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Perangkat</th>
                                    <th>Jenis</th>
                                    <th>Merek</th>
                                    <th>IP Address</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody id="deviceTableBody">

                                <?php if (count($devices) > 0): ?>

                                    <?php foreach ($devices as $index => $device): ?>

                                        <tr>

                                            <td><?= $index + 1 ?></td>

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

                                            <td>
                                                <div class="action-buttons">

                                                    <a
                                                        href="/netinventory/app/devices/edit.php?id=<?= (int)$device['id'] ?>"
                                                        class="btn-edit">
                                                        Edit
                                                    </a>

                                                    <form
                                                        action="/netinventory/app/devices/delete.php"
                                                        method="POST"
                                                        onsubmit="return confirm('Yakin ingin menghapus perangkat ini?')">

                                                        <input
                                                            type="hidden"
                                                            name="id"
                                                            value="<?= (int)$device['id'] ?>">

                                                        <button type="submit" class="btn-delete">
                                                            Hapus
                                                        </button>

                                                    </form>

                                                </div>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8" class="empty-state">
                                            Belum ada data perangkat.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>


                    <!-- Indikator pencarian -->
                    <div id="searchLoading" class="search-loading" style="display: none;">
                        Memuat data...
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
    <script src="/netinventory/assets/js/devices.js"></script>

</body>

</html>