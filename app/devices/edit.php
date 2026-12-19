<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validasi ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

// Ambil data perangkat
$stmt = $pdo->prepare("
    SELECT id, nama_perangkat, jenis, merek, ip_address, lokasi, status, keterangan
    FROM devices
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);
$device = $stmt->fetch();

if (!$device) {
    header('Location: /netinventory/app/devices/index.php');
    exit;
}

$pageTitle = 'Edit Perangkat';
$pageDescription = 'Perbarui informasi perangkat jaringan.';

// Fungsi escape output
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/topbar.php';
?>

<!-- CONTENT -->
<section class="dashboard-content">

    <div class="welcome-section">

        <div>
            <h2>Edit Data Perangkat</h2>

            <p>
                Perbarui informasi perangkat jaringan yang
                sudah terdaftar di NetInventory.
            </p>
        </div>

        <a href="/netinventory/app/devices/index.php" class="btn-secondary">
            ← Kembali
        </a>

    </div>

    <div class="content-card">

        <div class="card-heading">
            <div>
                <h3>Informasi Perangkat</h3>
                <p>Ubah informasi perangkat sesuai dengan kondisi terbaru.</p>
            </div>
        </div>

        <div class="device-form-container">

            <form action="/netinventory/app/devices/update.php" method="POST">

                <input type="hidden" name="id" value="<?= (int) $device['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Perangkat <span>*</span></label>
                        <input
                            type="text"
                            name="nama_perangkat"
                            value="<?= e($device['nama_perangkat']) ?>"
                            maxlength="100"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Jenis Perangkat <span>*</span></label>
                        <select name="jenis" required>
                            <option value="Router" <?= $device['jenis'] === 'Router' ? 'selected' : '' ?>>Router</option>
                            <option value="Switch" <?= $device['jenis'] === 'Switch' ? 'selected' : '' ?>>Switch</option>
                            <option value="Access Point" <?= $device['jenis'] === 'Access Point' ? 'selected' : '' ?>>Access Point</option>
                            <option value="Modem" <?= $device['jenis'] === 'Modem' ? 'selected' : '' ?>>Modem</option>
                            <option value="Server" <?= $device['jenis'] === 'Server' ? 'selected' : '' ?>>Server</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Merek <span>*</span></label>
                        <input
                            type="text"
                            name="merek"
                            value="<?= e($device['merek']) ?>"
                            maxlength="100"
                            required>
                    </div>

                    <div class="form-group">
                        <label>IP Address</label>
                        <input
                            type="text"
                            name="ip_address"
                            value="<?= e($device['ip_address']) ?>"
                            maxlength="45"
                            placeholder="Contoh: 192.168.1.1">
                    </div>

                    <div class="form-group">
                        <label>Lokasi <span>*</span></label>
                        <input
                            type="text"
                            name="lokasi"
                            value="<?= e($device['lokasi']) ?>"
                            maxlength="150"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Status <span>*</span></label>
                        <select name="status" required>
                            <option value="Aktif" <?= $device['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="Maintenance" <?= $device['status'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            <option value="Tidak Aktif" <?= $device['status'] === 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label>Keterangan</label>
                        <textarea
                            name="keterangan"
                            rows="4"
                            placeholder="Tambahkan keterangan perangkat jika diperlukan..."><?= e($device['keterangan']) ?></textarea>
                    </div>

                </div>

                <div class="form-actions">
                    <a href="/netinventory/app/devices/index.php" class="btn-secondary">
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