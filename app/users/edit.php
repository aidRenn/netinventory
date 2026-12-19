<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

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

// Validasi ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Ambil data pengguna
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

// Fungsi escape output
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$error = $_SESSION['user_error'] ?? '';
unset($_SESSION['user_error']);

$pageTitle = 'Edit Pengguna';
$pageDescription = 'Perbarui informasi akun pengguna.';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/topbar.php';
?>

<!-- CONTENT -->
<section class="dashboard-content">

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

            <form action="/netinventory/app/users/update.php" method="POST">

                <input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Lengkap <span>*</span></label>
                        <input
                            type="text"
                            name="nama"
                            value="<?= e($editUser['nama']) ?>"
                            maxlength="100"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Username <span>*</span></label>
                        <input
                            type="text"
                            name="username"
                            value="<?= e($editUser['username']) ?>"
                            maxlength="50"
                            pattern="[a-zA-Z0-9_.-]+"
                            title="Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung."
                            required>
                        <small>Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.</small>
                    </div>

                    <div class="form-group">
                        <label>Password Baru</label>
                        <input
                            type="password"
                            name="password"
                            placeholder="Kosongkan jika tidak diganti"
                            minlength="8">
                        <small>Isi hanya jika ingin mengganti password (minimal 8 karakter).</small>
                    </div>

                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <input
                            type="password"
                            name="password_confirmation"
                            placeholder="Masukkan ulang password baru"
                            minlength="8">
                    </div>

                    <div class="form-group">
                        <label>Hak Akses <span>*</span></label>
                        <select name="role" required>
                            <option value="Admin" <?= $editUser['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="Petugas" <?= $editUser['role'] === 'Petugas' ? 'selected' : '' ?>>Petugas</option>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <a href="/netinventory/app/users/index.php" class="btn-secondary">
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

<?php require __DIR__ . '/../includes/footer.php'; ?>