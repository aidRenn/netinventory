<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$user = $_SESSION['user'];
?>

<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">NI</div>

        <div>
            <h2>NetInventory</h2>
            <span>Inventory Management</span>
        </div>
    </div>

    <div class="sidebar-menu">

        <p class="menu-label">MENU UTAMA</p>

        <a href="/netinventory/app/dashboard.php"
            class="menu-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <span>▦</span>
            Dashboard
        </a>

        <a href="/netinventory/app/devices/index.php"
            class="menu-item <?= in_array($currentPage, ['index.php', 'create.php', 'edit.php']) && str_contains($_SERVER['PHP_SELF'], '/devices/') ? 'active' : '' ?>">
            <span>▤</span>
            Data Perangkat
        </a>

        <?php if ($user['role'] === 'Admin'): ?>

            <p class="menu-label">ADMINISTRASI</p>

            <a href="/netinventory/app/users/index.php"
                class="menu-item">
                <span>♙</span>
                Manajemen Pengguna
            </a>

        <?php endif; ?>

        <a href="/netinventory/app/logs/index.php"
            class="menu-item">
            <span>◷</span>
            Activity Logs
        </a>

    </div>

    <div class="sidebar-bottom">

        <div class="sidebar-user">

            <div class="user-avatar">
                <?= strtoupper(substr($user['nama'], 0, 1)) ?>
            </div>

            <div class="user-info">
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                <span><?= htmlspecialchars($user['role']) ?></span>
            </div>

        </div>

        <a href="/netinventory/app/auth/logout.php" class="logout-link">
            ↪ Keluar
        </a>

    </div>

</aside>

<main class="main-content">