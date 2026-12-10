<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'];

// Halaman ini hanya dapat diakses Admin
if ($user['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Pengguna - NetInventory</title>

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
                    <a href="/netinventory/app/users/index.php" class="menu-item active">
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
                    <h1>Tambah Pengguna</h1>
                    <p>Tambahkan akun pengguna baru ke dalam sistem.</p>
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
                        <h2>Tambah Pengguna Baru</h2>

                        <p>
                            Lengkapi informasi akun pengguna yang akan
                            diberikan akses ke dalam sistem NetInventory.
                        </p>
                    </div>

                    <a href="/netinventory/app/users/index.php" class="btn-secondary">
                        ← Kembali
                    </a>

                </div>


                <!-- FORM TAMBAH PENGGUNA -->
                <div class="content-card">

                    <div class="card-heading">
                        <div>
                            <h3>Informasi Pengguna</h3>
                            <p>Kolom dengan tanda (*) wajib diisi.</p>
                        </div>
                    </div>

                    <div class="device-form-container">

                        <form action="/netinventory/app/users/store.php" method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_token']) ?>">

                            <div class="form-grid">

                                <!-- Nama Lengkap -->
                                <div class="form-group">
                                    <label>Nama Lengkap <span>*</span></label>

                                    <input
                                        type="text"
                                        name="nama"
                                        placeholder="Masukkan nama lengkap"
                                        maxlength="100"
                                        required>
                                </div>


                                <!-- Username -->
                                <div class="form-group">
                                    <label>Username <span>*</span></label>

                                    <input
                                        type="text"
                                        name="username"
                                        placeholder="Masukkan username"
                                        maxlength="50"
                                        pattern="[a-zA-Z0-9_.-]+"
                                        title="Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung."
                                        required>

                                    <small>
                                        Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.
                                    </small>
                                </div>


                                <!-- Password -->
                                <div class="form-group">
                                    <label>Password <span>*</span></label>

                                    <input
                                        type="password"
                                        name="password"
                                        placeholder="Masukkan password"
                                        minlength="8"
                                        required>

                                    <small>
                                        Password minimal 8 karakter.
                                    </small>
                                </div>


                                <!-- Konfirmasi Password -->
                                <div class="form-group">
                                    <label>Konfirmasi Password <span>*</span></label>

                                    <input
                                        type="password"
                                        name="password_confirmation"
                                        placeholder="Masukkan ulang password"
                                        minlength="8"
                                        required>
                                </div>


                                <!-- Role -->
                                <div class="form-group">
                                    <label>Hak Akses <span>*</span></label>

                                    <select name="role" required>
                                        <option value="">Pilih hak akses</option>
                                        <option value="Admin">Admin</option>
                                        <option value="Petugas">Petugas</option>
                                    </select>
                                </div>

                            </div>


                            <!-- Tombol -->
                            <div class="form-actions">

                                <a
                                    href="/netinventory/app/users/index.php"
                                    class="btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" class="btn-primary">
                                    Simpan Pengguna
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