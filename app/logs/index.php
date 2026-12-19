<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/search.php';

$pageTitle = 'Log Aktivitas';
$pageDescription = 'Riwayat aktivitas pengguna dalam sistem NetInventory.';
$extraScripts = ['/netinventory/assets/js/live-search.js?v=1'];

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Daftar kolom yang diizinkan untuk filter pencarian
$logSearchFields = [
    'all' => [
        'label' => 'Semua Kolom',
        'columns' => [
            'users.nama',
            'users.username',
            'activity_logs.activity',
            'activity_logs.description',
        ],
    ],
    'nama' => [
        'label' => 'Nama Pengguna',
        'columns' => ['users.nama'],
    ],
    'username' => [
        'label' => 'Username',
        'columns' => ['users.username'],
    ],
    'activity' => [
        'label' => 'Aktivitas',
        'columns' => ['activity_logs.activity'],
    ],
    'description' => [
        'label' => 'Deskripsi',
        'columns' => ['activity_logs.description'],
    ],
];

$searchFilter = getSearchFilter($logSearchFields, 'search', 'field', 'all');

// 1. Hitung total data log
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
    {$searchFilter['whereSql']}
");

foreach ($searchFilter['bindings'] as $placeholder => $value) {
    $countStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}

$countStmt->execute();
$totalLogs = (int) $countStmt->fetchColumn();

$totalText = $searchFilter['keyword'] !== ''
    ? 'Ditemukan ' . number_format($totalLogs) . ' aktivitas.'
    : 'Total ' . number_format($totalLogs) . ' aktivitas tercatat.';

// 2. Hitung pagination
$pagination = getPagination($totalLogs);

// 3. Ambil data log sesuai filter & halaman aktif
$stmt = $pdo->prepare("
    SELECT
        activity_logs.activity,
        activity_logs.description,
        activity_logs.created_at,
        users.nama AS nama_user,
        users.username AS username
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
    {$searchFilter['whereSql']}
    ORDER BY activity_logs.created_at DESC
    LIMIT :limit OFFSET :offset
");

foreach ($searchFilter['bindings'] as $placeholder => $value) {
    $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}

$stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();

$logs = $stmt->fetchAll();

// Render baris tabel
ob_start();

if (count($logs) > 0):
    foreach ($logs as $index => $log):
?>
        <tr>
            <td><?= $pagination['offset'] + $index + 1 ?></td>

            <td>
                <strong><?= e($log['nama_user'] ?? 'Pengguna Dihapus') ?></strong>
                <?php if (!empty($log['username'])): ?>
                    <br><small>@<?= e($log['username']) ?></small>
                <?php endif; ?>
            </td>

            <td><?= e($log['activity']) ?></td>

            <td><?= e($log['description']) ?></td>

            <td><?= e(date('d-m-Y H:i:s', strtotime($log['created_at']))) ?></td>
        </tr>
    <?php
    endforeach;
else:
    ?>
    <tr>
        <td colspan="5" class="empty-state">
            <?php if ($searchFilter['keyword'] !== ''): ?>
                Tidak ditemukan aktivitas dengan kata kunci "<?= e($searchFilter['keyword']) ?>"
                pada kolom <strong><?= e($searchFilter['fieldLabel']) ?></strong>.
            <?php else: ?>
                Belum ada aktivitas yang tercatat.
            <?php endif; ?>
        </td>
    </tr>
<?php
endif;

$rowsHtml = ob_get_clean();

// Render pagination bar
ob_start();

renderPagination('/netinventory/app/logs/index.php', $pagination, [
    'itemLabel' => 'aktivitas',
    'selectId' => 'logLimitSelect',
    'params' => getSearchParams($searchFilter),
]);

$paginationHtml = ob_get_clean();

// Respons JSON untuk live search
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'total' => $totalLogs,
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
            <h2>Riwayat Aktivitas</h2>

            <p>
                Pantau aktivitas yang dilakukan oleh pengguna
                selama menggunakan sistem.
            </p>
        </div>
    </div>

    <!-- TABEL LOG -->
    <div class="content-card">

        <div class="card-heading">

            <div>
                <h3>Daftar Log Aktivitas</h3>

                <p id="logTotalText">
                    <?= e($totalText) ?>
                </p>
            </div>

            <?php renderSearchForm('/netinventory/app/logs/index.php', $searchFilter, [
                'placeholder' => 'Cari aktivitas...',
                'inputId' => 'logSearchInput',
                'limit' => $pagination['limit'],
                'defaultLimit' => $pagination['defaultLimit'],
                'liveSearch' => true,
                'targetBody' => '#logTableBody',
                'targetPagination' => '#logPagination',
                'targetTotal' => '#logTotalText',
                'targetLoading' => '#logSearchLoading',
            ]); ?>

        </div>

        <div class="table-responsive">

            <table class="dashboard-table device-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Deskripsi</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody id="logTableBody">
                    <?= $rowsHtml ?>
                </tbody>

            </table>

        </div>

        <div id="logSearchLoading" class="search-loading" style="display: none;">
            Memuat data...
        </div>

        <div id="logPagination">
            <?= $paginationHtml ?>
        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>