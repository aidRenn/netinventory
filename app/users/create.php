<?php

require_once __DIR__ . '/../includes/auth_check.php';

$user = $_SESSION['user'];

// Khusus Admin
if ($user['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi escape output
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$error = $_SESSION['user_error'] ?? '';
unset($_SESSION['user_error']);

$pageTitle = 'Tambah Pengguna';
$pageDescription = 'Tambahkan akun pengguna baru ke dalam sistem.';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/topbar.php';
?>

<!-- CONTENT -->
<section class="dashboard-content">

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

    <?php if ($error !== ''): ?>
        <div class="alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card">

        <div class="card-heading">
            <div>
                <h3>Informasi Pengguna</h3>
                <p>Kolom dengan tanda (*) wajib diisi.</p>
            </div>
        </div>

        <div class="device-form-container">

            <form action="/netinventory/app/users/store.php" method="POST">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Lengkap <span>*</span></label>
                        <input
                            type="text"
                            name="nama"
                            placeholder="Masukkan nama lengkap"
                            maxlength="100"
                            required>
                    </div>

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
                        <small>Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.</small>
                    </div>

                    <div class="form-group">
                        <label>Password <span>*</span></label>
                        <input
                            type="password"
                            name="password"
                            placeholder="Masukkan password"
                            minlength="8"
                            required>
                        <small>Password minimal 8 karakter.</small>
                    </div>

                    <div class="form-group">
                        <label>Konfirmasi Password <span>*</span></label>
                        <input
                            type="password"
                            name="password_confirmation"
                            placeholder="Masukkan ulang password"
                            minlength="8"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Hak Akses <span>*</span></label>
                        <select name="role" required>
                            <option value="">Pilih hak akses</option>
                            <option value="Admin">Admin</option>
                            <option value="Petugas">Petugas</option>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <a href="/netinventory/app/users/index.php" class="btn-secondary">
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

<?php require __DIR__ . '/../includes/footer.php'; ?>