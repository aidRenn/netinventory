<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'];

// Halaman ini hanya dapat diakses Admin
if ($user['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

$pageTitle = 'Edit Pengguna';
$pageDescription = 'Perbarui informasi akun pengguna.';

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Mengambil ID pengguna
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Mengambil data pengguna
$stmt = $pdo->prepare("
    SELECT id, nama, username, role
    FROM users
    WHERE id = ?
");

$stmt->execute([$id]);

$editUser = $stmt->fetch();

if (!$editUser) {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Pesan error
$error = $_SESSION['user_error'] ?? '';
unset($_SESSION['user_error']);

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

                <a href="/netinventory/app/users/index.php" class="menu-item active">
                    <span class="menu-icon">♙</span>
                    <span>Manajemen Pengguna</span>
                </a>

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
                    <h1>Edit Pengguna</h1>
                    <p>Perbarui informasi akun pengguna.</p>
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

                <!-- JUDUL HALAMAN -->
                <div class="welcome-section">

                    <div>
                        <h2>Edit Pengguna</h2>

                        <p>
                            Perbarui informasi akun pengguna yang dipilih
                            sesuai kebutuhan.
                        </p>
                    </div>

                    <a href="/netinventory/app/users/index.php" class="btn-secondary">
                        ← Kembali
                    </a>

                </div>


                <!-- PESAN ERROR -->
                <?php if ($error): ?>

                    <div class="alert-danger">
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>


                <!-- FORM EDIT PENGGUNA -->
                <div class="content-card">

                    <div class="card-heading">

                        <div>
                            <h3>Informasi Pengguna</h3>

                            <p>
                                Kolom dengan tanda (*) wajib diisi.
                            </p>
                        </div>

                    </div>

                    <div class="device-form-container">

                        <form action="/netinventory/app/users/update.php" method="POST">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$editUser['id'] ?>">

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
                                        value="<?= e($editUser['nama']) ?>"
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
                                        value="<?= e($editUser['username']) ?>"
                                        placeholder="Masukkan username"
                                        maxlength="50"
                                        pattern="[a-zA-Z0-9_.-]+"
                                        title="Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung."
                                        required>

                                    <small>
                                        Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.
                                    </small>

                                </div>


                                <!-- Password Baru -->
                                <div class="form-group">

                                    <label>Password Baru</label>

                                    <input
                                        type="password"
                                        name="password"
                                        placeholder="Kosongkan jika tidak diganti"
                                        minlength="8">

                                    <small>
                                        Isi hanya jika ingin mengganti password.
                                    </small>

                                </div>


                                <!-- Konfirmasi Password -->
                                <div class="form-group">

                                    <label>Konfirmasi Password Baru</label>

                                    <input
                                        type="password"
                                        name="password_confirmation"
                                        placeholder="Masukkan ulang password baru"
                                        minlength="8">

                                </div>


                                <!-- Role -->
                                <div class="form-group">

                                    <label>Hak Akses <span>*</span></label>

                                    <select name="role" required>

                                        <option
                                            value="Admin"
                                            <?= $editUser['role'] === 'Admin' ? 'selected' : '' ?>>
                                            Admin
                                        </option>

                                        <option
                                            value="Petugas"
                                            <?= $editUser['role'] === 'Petugas' ? 'selected' : '' ?>>
                                            Petugas
                                        </option>

                                    </select>

                                </div>

                            </div>


                            <!-- TOMBOL -->
                            <div class="form-actions">

                                <a
                                    href="/netinventory/app/users/index.php"
                                    class="btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" class="btn-primary">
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