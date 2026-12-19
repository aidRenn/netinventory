<?php
$currentScript = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '');
$sidebarUser = $_SESSION['user'] ?? ['nama' => 'Pengguna', 'role' => ''];
$sidebarUserName = (string) ($sidebarUser['nama'] ?? 'Pengguna');
$sidebarUserRole = (string) ($sidebarUser['role'] ?? '');
$trimmedUserName = trim($sidebarUserName);
$sidebarInitial = $trimmedUserName !== '' ? strtoupper(substr($trimmedUserName, 0, 1)) : '?';

$isDashboard = strpos($currentScript, '/app/dashboard.php') !== false;
$isDevices = strpos($currentScript, '/app/devices/') !== false;
$isUsers = strpos($currentScript, '/app/users/') !== false;
$isLogs = strpos($currentScript, '/app/logs/') !== false;
?>

<!-- SIDEBAR -->
<aside id="appSidebar" class="sidebar">

    <div class="sidebar-brand">
        <div class="sidebar-brand-left">
            <div class="brand-logo">NI</div>

            <div class="brand-info">
                <h2>NetInventory</h2>
                <span>Network Inventory System</span>
            </div>
        </div>

        <button
            type="button"
            id="sidebarToggle"
            class="sidebar-toggle"
            aria-controls="appSidebar"
            aria-expanded="false"
            aria-label="Buka menu navigasi">
            <span class="hamburger-icon" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </button>
    </div>

    <div class="sidebar-menu">

        <p class="menu-label">MENU UTAMA</p>

        <a href="/netinventory/app/dashboard.php" class="menu-item<?= $isDashboard ? ' active' : '' ?>">
            <span class="menu-icon">▦</span>
            <span>Dashboard</span>
        </a>

        <a href="/netinventory/app/devices/index.php" class="menu-item<?= $isDevices ? ' active' : '' ?>">
            <span class="menu-icon">▣</span>
            <span>Data Perangkat</span>
        </a>

        <?php if ($sidebarUserRole === 'Admin'): ?>
            <a href="/netinventory/app/users/index.php" class="menu-item<?= $isUsers ? ' active' : '' ?>">
                <span class="menu-icon">♙</span>
                <span>Manajemen Pengguna</span>
            </a>
        <?php endif; ?>

        <a href="/netinventory/app/logs/index.php" class="menu-item<?= $isLogs ? ' active' : '' ?>">
            <span class="menu-icon">◷</span>
            <span>Log Aktivitas</span>
        </a>

    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="user-avatar">
                <?= htmlspecialchars($sidebarInitial, ENT_QUOTES, 'UTF-8') ?>
            </div>

            <div class="sidebar-user-info">
                <strong><?= htmlspecialchars($sidebarUserName, ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($sidebarUserRole, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <a
            href="/netinventory/app/auth/logout.php"
            class="logout-link"
            data-confirm-logout
            data-confirm-title="Konfirmasi Keluar"
            data-confirm-message="Apakah Anda yakin ingin keluar dari sistem NetInventory?"
            data-confirm-ok="Ya, Keluar">
            <span>↪</span>
            Keluar
        </a>
    </div>

</aside>

<!-- MAIN CONTENT -->
<main class="main-content">