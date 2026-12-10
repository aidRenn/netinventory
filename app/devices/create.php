<?php

require_once __DIR__ . '/../includes/auth_check.php';

$user = $_SESSION['user'];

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

    <title>Tambah Perangkat - NetInventory</title>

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
                    <h1>Tambah Perangkat</h1>
                    <p>Tambahkan perangkat jaringan baru ke inventory.</p>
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
                        <h2>Tambah Perangkat Baru</h2>

                        <p>
                            Lengkapi informasi perangkat jaringan
                            yang akan ditambahkan ke dalam inventory.
                        </p>
                    </div>

                    <a href="/netinventory/app/devices/index.php" class="btn-secondary">
                        ← Kembali
                    </a>

                </div>


                <!-- FORM TAMBAH PERANGKAT -->
                <div class="content-card">

                    <div class="card-heading">
                        <div>
                            <h3>Informasi Perangkat</h3>
                            <p>Kolom dengan tanda (*) wajib diisi.</p>
                        </div>
                    </div>

                    <div class="device-form-container">

                        <form action="/netinventory/app/devices/store.php" method="POST">

                            <div class="form-grid">

                                <!-- Nama Perangkat -->
                                <div class="form-group">
                                    <label>Nama Perangkat <span>*</span></label>

                                    <input
                                        type="text"
                                        name="nama_perangkat"
                                        placeholder="Contoh: Router Utama"
                                        maxlength="100"
                                        required>
                                </div>


                                <!-- Jenis Perangkat -->
                                <div class="form-group">
                                    <label>Jenis Perangkat <span>*</span></label>

                                    <select name="jenis" required>
                                        <option value="">Pilih jenis perangkat</option>
                                        <option value="Router">Router</option>
                                        <option value="Switch">Switch</option>
                                        <option value="Access Point">Access Point</option>
                                        <option value="Modem">Modem</option>
                                        <option value="Server">Server</option>
                                    </select>
                                </div>


                                <!-- Merek -->
                                <div class="form-group">
                                    <label>Merek <span>*</span></label>

                                    <input
                                        type="text"
                                        name="merek"
                                        placeholder="Contoh: MikroTik"
                                        maxlength="100"
                                        required>
                                </div>


                                <!-- IP Address -->
                                <div class="form-group">
                                    <label>IP Address</label>

                                    <input
                                        type="text"
                                        name="ip_address"
                                        placeholder="Contoh: 192.168.1.1"
                                        maxlength="45">

                                    <small>
                                        Kosongkan jika perangkat tidak memiliki IP Address.
                                    </small>
                                </div>


                                <!-- Lokasi -->
                                <div class="form-group">
                                    <label>Lokasi <span>*</span></label>

                                    <input
                                        type="text"
                                        name="lokasi"
                                        placeholder="Contoh: Ruang Server"
                                        maxlength="150"
                                        required>
                                </div>


                                <!-- Status -->
                                <div class="form-group">
                                    <label>Status <span>*</span></label>

                                    <select name="status" required>
                                        <option value="Aktif">Aktif</option>
                                        <option value="Maintenance">Maintenance</option>
                                        <option value="Tidak Aktif">Tidak Aktif</option>
                                    </select>
                                </div>


                                <!-- Keterangan -->
                                <div class="form-group full-width">
                                    <label>Keterangan</label>

                                    <textarea
                                        name="keterangan"
                                        rows="4"
                                        placeholder="Masukkan keterangan tambahan..."></textarea>
                                </div>

                            </div>


                            <!-- Tombol -->
                            <div class="form-actions">

                                <a
                                    href="/netinventory/app/devices/index.php"
                                    class="btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" class="btn-primary">
                                    Simpan Perangkat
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