<?php
$user = $_SESSION['user'];
?>

<header class="topbar">

    <div>
        <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>

        <p>
            <?= htmlspecialchars($pageDescription ?? 'Sistem Inventory Provider Jaringan Internet') ?>
        </p>
    </div>

    <div class="topbar-profile">

        <div class="profile-avatar">
            <?= strtoupper(substr($user['nama'], 0, 1)) ?>
        </div>

        <div>
            <strong><?= htmlspecialchars($user['nama']) ?></strong>
            <span><?= htmlspecialchars($user['role']) ?></span>
        </div>

    </div>

</header>