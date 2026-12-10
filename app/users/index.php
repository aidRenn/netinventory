<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'];

// ==========================================
// KHUSUS ADMIN
// ==========================================
if ($user['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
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
// PENCARIAN PENGGUNA
// ==========================================
$keyword = trim($_GET['q'] ?? '');

if ($keyword !== '') {

    $stmt = $pdo->prepare("
        SELECT id, nama, username, role, created_at
        FROM users
        WHERE nama LIKE :nama_keyword
           OR username LIKE :username_keyword
        ORDER BY created_at DESC
    ");

    $searchKeyword = '%' . $keyword . '%';

    $stmt->execute([
        'nama_keyword' => $searchKeyword,
        'username_keyword' => $searchKeyword
    ]);
} else {

    $stmt = $pdo->query("
        SELECT id, nama, username, role, created_at
        FROM users
        ORDER BY created_at DESC
    ");
}

$users = $stmt->fetchAll();

// ==========================================
// TOTAL SELURUH PENGGUNA
// ==========================================
$totalStmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM users
");

$totalUsers = (int) $totalStmt->fetch()['total'];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pengguna - NetInventory</title>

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

                <a href="/netinventory/app/devices/index.php" class="menu-item">
                    <span class="menu-icon">▣</span>
                    <span>Data Perangkat</span>
                </a>

                <a href="/netinventory/app/users/index.php" class="menu-item active">
                    <span class="menu-icon">♙</span>
                    <span>Manajemen Pengguna</span>
                </a>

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
                    <h1>Manajemen Pengguna</h1>
                    <p>Kelola akun pengguna NetInventory.</p>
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
                        <h2>Daftar Pengguna</h2>

                        <p>
                            Kelola akun Admin dan Petugas yang terdaftar
                            dalam sistem NetInventory.
                        </p>
                    </div>

                    <a href="/netinventory/app/users/create.php" class="btn-primary">
                        + Tambah Pengguna
                    </a>

                </div>

                <!-- NOTIFIKASI -->
                <?php if (isset($_GET['success'])): ?>

                    <div class="alert-success">

                        <?php
                        if ($_GET['success'] === 'created') {
                            echo 'Pengguna berhasil ditambahkan.';
                        } elseif ($_GET['success'] === 'updated') {
                            echo 'Data pengguna berhasil diperbarui.';
                        } elseif ($_GET['success'] === 'deleted') {
                            echo 'Pengguna berhasil dihapus.';
                        }
                        ?>

                    </div>

                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>

                    <div class="alert-danger">

                        <?php
                        if ($_GET['error'] === 'duplicate_username') {
                            echo 'Username sudah digunakan pengguna lain.';
                        } else {
                            echo 'Terjadi kesalahan. Silakan periksa kembali data.';
                        }
                        ?>

                    </div>

                <?php endif; ?>

                <!-- TABEL PENGGUNA -->
                <div class="content-card">

                    <!-- HEADER KARTU -->
                    <div class="card-heading">

                        <div>
                            <h3>Data Pengguna</h3>

                            <p>
                                Total <?= number_format($totalUsers) ?>
                                pengguna terdaftar.
                            </p>
                        </div>

                        <!-- PENCARIAN -->
                        <form
                            method="GET"
                            action="/netinventory/app/users/index.php"
                            class="search-box">

                            <input
                                type="text"
                                name="q"
                                placeholder="Cari pengguna..."
                                value="<?= e($keyword) ?>"
                                autocomplete="off">

                            <span>⌕</span>

                        </form>

                    </div>

                    <!-- TABEL -->
                    <div class="table-responsive">

                        <table class="dashboard-table user-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Pengguna</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($users) > 0): ?>

                                    <?php foreach ($users as $index => $item): ?>

                                        <tr>

                                            <td>
                                                <?= $index + 1 ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?= e($item['nama']) ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?= e($item['username']) ?>
                                            </td>

                                            <td>
                                                <span class="role-label <?= $item['role'] === 'Admin' ? 'role-admin' : 'role-petugas' ?>">
                                                    <?= e($item['role']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php
                                                $createdAt = strtotime($item['created_at']);

                                                echo $createdAt
                                                    ? date('d-m-Y H:i', $createdAt)
                                                    : '-';
                                                ?>
                                            </td>

                                            <td>

                                                <div class="action-buttons">

                                                    <a
                                                        href="/netinventory/app/users/edit.php?id=<?= (int)$item['id'] ?>"
                                                        class="btn-edit">
                                                        Edit
                                                    </a>

                                                    <?php if ((int)$item['id'] !== (int)$user['id']): ?>

                                                        <form
                                                            action="/netinventory/app/users/delete.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">

                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= (int)$item['id'] ?>">

                                                            <input
                                                                type="hidden"
                                                                name="csrf_token"
                                                                value="<?= e($_SESSION['csrf_token']) ?>">

                                                            <button type="submit" class="btn-delete">
                                                                Hapus
                                                            </button>

                                                        </form>

                                                    <?php else: ?>

                                                        <span class="self-account-label">
                                                            Akun Anda
                                                        </span>

                                                    <?php endif; ?>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="empty-state">

                                            <?php if ($keyword !== ''): ?>

                                                Pengguna dengan kata kunci
                                                "<?= e($keyword) ?>" tidak ditemukan.

                                            <?php else: ?>

                                                Belum ada data pengguna.

                                            <?php endif; ?>

                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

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