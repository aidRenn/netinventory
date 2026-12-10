<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Activity Logs';
$pageDescription = 'Riwayat aktivitas pengguna dalam sistem NetInventory.';

$user = $_SESSION['user'];

// Mengamankan output
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Pencarian Activity Logs
$keyword = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        activity_logs.id,
        activity_logs.activity,
        activity_logs.description,
        activity_logs.created_at,
        users.nama AS nama_user,
        users.username AS username
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
";

$params = [];

if ($keyword !== '') {
    $sql .= "
        WHERE
            users.nama LIKE :nama
            OR users.username LIKE :username
            OR activity_logs.activity LIKE :activity
            OR activity_logs.description LIKE :description
    ";

    $searchKeyword = '%' . $keyword . '%';

    $params = [
        'nama' => $searchKeyword,
        'username' => $searchKeyword,
        'activity' => $searchKeyword,
        'description' => $searchKeyword
    ];
}

$sql .= "
    ORDER BY activity_logs.created_at DESC
    LIMIT 100
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$logs = $stmt->fetchAll();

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

                <a href="/netinventory/app/devices/index.php" class="menu-item">
                    <span class="menu-icon">▣</span>
                    <span>Data Perangkat</span>
                </a>

                <?php if ($user['role'] === 'Admin'): ?>

                    <a href="/netinventory/app/users/index.php" class="menu-item">
                        <span class="menu-icon">♙</span>
                        <span>Manajemen Pengguna</span>
                    </a>

                <?php endif; ?>

                <a href="/netinventory/app/logs/index.php" class="menu-item active">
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
                        <h2>Riwayat Aktivitas</h2>

                        <p>
                            Pantau aktivitas yang dilakukan oleh pengguna
                            selama menggunakan sistem.
                        </p>
                    </div>

                </div>

                <!-- TABEL ACTIVITY LOGS -->
                <div class="content-card">

                    <!-- HEADER KARTU -->
                    <div class="card-heading">

                        <div>
                            <h3>Daftar Log Aktivitas</h3>

                            <p>
                                Menampilkan maksimal
                                <?= number_format(count($logs)) ?>
                                aktivitas terbaru.
                            </p>
                        </div>

                        <!-- PENCARIAN -->
                        <form
                            action="/netinventory/app/logs/index.php"
                            method="GET"
                            class="search-box">

                            <input
                                type="text"
                                name="search"
                                placeholder="Cari aktivitas..."
                                value="<?= e($keyword) ?>"
                                autocomplete="off">

                            <span>⌕</span>

                        </form>

                    </div>

                    <!-- TABEL -->
                    <div class="table-responsive">

                        <table class="dashboard-table device-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Pengguna</th>
                                    <th>Aktivitas</th>
                                    <th>Deskripsi</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($logs) > 0): ?>

                                    <?php foreach ($logs as $index => $log): ?>

                                        <tr>

                                            <td>
                                                <?= $index + 1 ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?= e($log['nama_user'] ?? 'Pengguna Dihapus') ?>
                                                </strong>

                                                <?php if (!empty($log['username'])): ?>
                                                    <br>
                                                    <small>
                                                        @<?= e($log['username']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?= e($log['activity']) ?>
                                            </td>

                                            <td>
                                                <?= e($log['description']) ?>
                                            </td>

                                            <td>
                                                <?= e(date(
                                                    'd-m-Y H:i:s',
                                                    strtotime($log['created_at'])
                                                )) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" class="empty-state">

                                            <?php if ($keyword !== ''): ?>

                                                Tidak ditemukan aktivitas dengan kata kunci
                                                "<?= e($keyword) ?>".

                                            <?php else: ?>

                                                Belum ada aktivitas yang tercatat.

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