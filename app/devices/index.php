<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/search.php';

$pageTitle = 'Data Perangkat';
$pageDescription = 'Kelola seluruh inventory perangkat jaringan.';
$extraScripts = ['/netinventory/assets/js/live-search.js?v=1'];

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Daftar kolom yang diizinkan untuk filter pencarian
$deviceSearchFields = [
    'all' => [
        'label' => 'Semua Kolom',
        'columns' => [
            'nama_perangkat',
            'jenis',
            'merek',
            'ip_address',
            'lokasi',
            'status',
        ],
    ],
    'nama_perangkat' => [
        'label' => 'Nama Perangkat',
        'columns' => ['nama_perangkat'],
    ],
    'jenis' => [
        'label' => 'Jenis',
        'columns' => ['jenis'],
    ],
    'merek' => [
        'label' => 'Merek',
        'columns' => ['merek'],
    ],
    'ip_address' => [
        'label' => 'IP Address',
        'columns' => ['ip_address'],
    ],
    'lokasi' => [
        'label' => 'Lokasi',
        'columns' => ['lokasi'],
    ],
    'status' => [
        'label' => 'Status',
        'columns' => ['status'],
    ],
];

$searchFilter = getSearchFilter($deviceSearchFields, 'keyword', 'field', 'all');

// 1. Hitung total perangkat
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM devices
    {$searchFilter['whereSql']}
");

foreach ($searchFilter['bindings'] as $placeholder => $value) {
    $countStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}

$countStmt->execute();
$totalDevices = (int) $countStmt->fetchColumn();

$totalText = $searchFilter['keyword'] !== ''
    ? 'Ditemukan ' . number_format($totalDevices) . ' perangkat.'
    : 'Total ' . number_format($totalDevices) . ' perangkat terdaftar.';

// 2. Hitung pagination
$pagination = getPagination($totalDevices);

// 3. Ambil data perangkat sesuai filter & halaman aktif
$stmt = $pdo->prepare("
    SELECT id, nama_perangkat, jenis, merek, ip_address, lokasi, status
    FROM devices
    {$searchFilter['whereSql']}
    ORDER BY created_at DESC, id DESC
    LIMIT :limit OFFSET :offset
");

foreach ($searchFilter['bindings'] as $placeholder => $value) {
    $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}

$stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();

$devices = $stmt->fetchAll();

// Render baris tabel
ob_start();

if (count($devices) > 0):
    foreach ($devices as $index => $device):
?>
        <tr>
            <td><?= $pagination['offset'] + $index + 1 ?></td>

            <td>
                <strong><?= e($device['nama_perangkat']) ?></strong>
            </td>

            <td><?= e($device['jenis']) ?></td>

            <td><?= e($device['merek']) ?></td>

            <td><?= e($device['ip_address'] ?: '-') ?></td>

            <td><?= e($device['lokasi']) ?></td>

            <td>
                <span class="status-badge status-<?= e(strtolower(str_replace(' ', '-', $device['status']))) ?>">
                    <?= e($device['status']) ?>
                </span>
            </td>

            <td>
                <div class="action-buttons">

                    <a
                        href="/netinventory/app/devices/edit.php?id=<?= (int) $device['id'] ?>"
                        class="btn-edit">
                        Edit
                    </a>

                    <form
                        action="/netinventory/app/devices/delete.php"
                        method="POST"
                        data-confirm-delete
                        data-confirm-title="Hapus Perangkat"
                        data-item-type="perangkat"
                        data-item-name="<?= e($device['nama_perangkat']) ?>">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $device['id'] ?>">

                        <button type="submit" class="btn-delete">
                            Hapus
                        </button>

                    </form>

                </div>
            </td>
        </tr>
    <?php
    endforeach;
else:
    ?>
    <tr>
        <td colspan="8" class="empty-state">
            <?php if ($searchFilter['keyword'] !== ''): ?>
                Data perangkat dengan kata kunci "<?= e($searchFilter['keyword']) ?>"
                pada kolom <strong><?= e($searchFilter['fieldLabel']) ?></strong> tidak ditemukan.
            <?php else: ?>
                Belum ada data perangkat.
            <?php endif; ?>
        </td>
    </tr>
<?php
endif;

$rowsHtml = ob_get_clean();

// Render pagination bar
ob_start();

renderPagination('/netinventory/app/devices/index.php', $pagination, [
    'itemLabel' => 'perangkat',
    'selectId' => 'deviceLimitSelect',
    'params' => getSearchParams($searchFilter),
]);

$paginationHtml = ob_get_clean();

// Respons JSON untuk live search
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'total' => $totalDevices,
        'totalText' => $totalText,
        'page' => $pagination['page'],
        'limit' => $pagination['limit'],
        'rows' => $rowsHtml,
        'pagination' => $paginationHtml,
    ]);
    exit;
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/topbar.php';
?>

<!-- CONTENT -->
<section class="dashboard-content">

    <div class="welcome-section">

        <div>
            <h2>Daftar Perangkat</h2>

            <p>
                Kelola dan pantau seluruh perangkat jaringan
                yang terdaftar di NetInventory.
            </p>
        </div>

        <a href="/netinventory/app/devices/create.php" class="btn-primary">
            + Tambah Perangkat
        </a>

    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert-success">
            <?php
            if ($_GET['success'] === 'created') {
                echo 'Perangkat berhasil ditambahkan.';
            } elseif ($_GET['success'] === 'updated') {
                echo 'Data perangkat berhasil diperbarui.';
            } elseif ($_GET['success'] === 'deleted') {
                echo 'Perangkat berhasil dihapus.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- TABEL PERANGKAT -->
    <div class="content-card">

        <div class="card-heading">

            <div>
                <h3>Data Inventory</h3>

                <p id="deviceTotalText">
                    <?= e($totalText) ?>
                </p>
            </div>

            <?php renderSearchForm('/netinventory/app/devices/index.php', $searchFilter, [
                'placeholder' => 'Cari perangkat...',
                'inputId' => 'deviceSearch',
                'limit' => $pagination['limit'],
                'defaultLimit' => $pagination['defaultLimit'],
                'liveSearch' => true,
                'targetBody' => '#deviceTableBody',
                'targetPagination' => '#devicePagination',
                'targetTotal' => '#deviceTotalText',
                'targetLoading' => '#searchLoading',
            ]); ?>

        </div>

        <div class="table-responsive">

            <table class="dashboard-table device-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Perangkat</th>
                        <th>Jenis</th>
                        <th>Merek</th>
                        <th>IP Address</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="deviceTableBody">
                    <?= $rowsHtml ?>
                </tbody>

            </table>

        </div>

        <div id="searchLoading" class="search-loading" style="display: none;">
            Memuat data...
        </div>

        <div id="devicePagination">
            <?= $paginationHtml ?>
        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>