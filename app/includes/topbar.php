<?php
$user = $_SESSION['user'];
$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? 'Sistem Inventory Provider Jaringan Internet';
?>

<header class="topbar">

    <div>
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="topbar-user">

        <div class="topbar-user-info">
            <strong><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="user-avatar">
            <?= htmlspecialchars(strtoupper(substr($user['nama'], 0, 1)), ENT_QUOTES, 'UTF-8') ?>
        </div>

    </div>

</header>