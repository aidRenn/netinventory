<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/search.php';

$user = $_SESSION['user'];

// Khusus Admin
if ($user['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Manajemen Pengguna';
$pageDescription = 'Kelola akun pengguna NetInventory.';
$extraScripts = ['/netinventory/assets/js/live-search.js?v=1'];

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Daftar kolom yang diizinkan untuk filter pencarian
$userSearchFields = [
    'all' => [
        'label' => 'Semua Kolom',
        'columns' => ['nama', 'username', 'role'],
    ],
    'nama' => [
        'label' => 'Nama Pengguna',
        'columns' => ['nama'],
    ],
    'username' => [
        'label' => 'Username',
        'columns' => ['username'],
    ],
    'role' => [
        'label' => 'Role',
        'columns' => ['role'],
    ],
];

$searchFilter = getSearchFilter($userSearchFields, 'q', 'field', 'all');

// 1. Hitung total data pengguna
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM users
    {$searchFilter['whereSql']}
");

foreach ($searchFilter['bindings'] as $placeholder => $value) {
    $countStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}

$countStmt->execute();
$totalUsers = (int) $countStmt->fetchColumn();

$totalText = $searchFilter['keyword'] !== ''
    ? 'Ditemukan ' . number_format($totalUsers) . ' pengguna.'
    : 'Total ' . number_format($totalUsers) . ' pengguna terdaftar.';

// 2. Hitung pagination
$pagination = getPagination($totalUsers);

// 3. Ambil data pengguna sesuai filter & halaman aktif
$stmt = $pdo->prepare("
    SELECT id, nama, username, role, created_at
    FROM users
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

$users = $stmt->fetchAll();

// Render baris tabel
ob_start();

if (count($users) > 0):
    foreach ($users as $index => $item):
?>
        <tr>
            <td><?= $pagination['offset'] + $index + 1 ?></td>

            <td>
                <strong><?= e($item['nama']) ?></strong>
            </td>

            <td><?= e($item['username']) ?></td>

            <td>
                <span class="role-label <?= $item['role'] === 'Admin' ? 'role-admin' : 'role-petugas' ?>">
                    <?= e($item['role']) ?>
                </span>
            </td>

            <td>
                <?php
                $createdAt = strtotime($item['created_at']);
                echo $createdAt ? date('d-m-Y H:i', $createdAt) : '-';
                ?>
            </td>

            <td>
                <div class="action-buttons">

                    <a
                        href="/netinventory/app/users/edit.php?id=<?= (int) $item['id'] ?>"
                        class="btn-edit">
                        Edit
                    </a>

                    <?php if ((int) $item['id'] !== (int) $user['id']): ?>

                        <form
                            action="/netinventory/app/users/delete.php"
                            method="POST"
                            data-confirm-delete
                            data-confirm-title="Hapus Pengguna"
                            data-item-type="pengguna"
                            data-item-name="<?= e($item['username']) ?>">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $item['id'] ?>">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_token']) ?>">

                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>

                        </form>

                    <?php else: ?>

                        <span class="self-account-label">
                            Akun Anda
                        </span>

                    <?php endif; ?>

                </div>
            </td>
        </tr>
    <?php
    endforeach;
else:
    ?>
    <tr>
        <td colspan="6" class="empty-state">
            <?php if ($searchFilter['keyword'] !== ''): ?>
                Pengguna dengan kata kunci "<?= e($searchFilter['keyword']) ?>"
                pada kolom <strong><?= e($searchFilter['fieldLabel']) ?></strong> tidak ditemukan.
            <?php else: ?>
                Belum ada data pengguna.
            <?php endif; ?>
        </td>
    </tr>
<?php
endif;

$rowsHtml = ob_get_clean();

// Render pagination bar
ob_start();

renderPagination('/netinventory/app/users/index.php', $pagination, [
    'itemLabel' => 'pengguna',
    'selectId' => 'userLimitSelect',
    'params' => getSearchParams($searchFilter),
]);

$paginationHtml = ob_get_clean();

// Respons JSON untuk live search
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'total' => $totalUsers,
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
            <h2>Daftar Pengguna</h2>

            <p>
                Kelola akun Admin dan Petugas yang terdaftar
                dalam sistem NetInventory.
            </p>
        </div>

        <a href="/netinventory/app/users/create.php" class="btn-primary">
            + Tambah Pengguna
        </a>

    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert-success">
            <?php
            if ($_GET['success'] === 'created') {
                echo 'Pengguna berhasil ditambahkan.';
            } elseif ($_GET['success'] === 'updated') {
                echo 'Data pengguna berhasil diperbarui.';
            } elseif ($_GET['success'] === 'deleted') {
                echo 'Pengguna berhasil dihapus.';
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert-danger">
            <?php
            if ($_GET['error'] === 'duplicate_username') {
                echo 'Username sudah digunakan pengguna lain.';
            } else {
                echo 'Terjadi kesalahan. Silakan periksa kembali data.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- TABEL PENGGUNA -->
    <div class="content-card">

        <div class="card-heading">

            <div>
                <h3>Data Pengguna</h3>

                <p id="userTotalText">
                    <?= e($totalText) ?>
                </p>
            </div>

            <?php renderSearchForm('/netinventory/app/users/index.php', $searchFilter, [
                'placeholder' => 'Cari pengguna...',
                'inputId' => 'userSearchInput',
                'limit' => $pagination['limit'],
                'defaultLimit' => $pagination['defaultLimit'],
                'liveSearch' => true,
                'targetBody' => '#userTableBody',
                'targetPagination' => '#userPagination',
                'targetTotal' => '#userTotalText',
                'targetLoading' => '#userSearchLoading',
            ]); ?>

        </div>

        <div class="table-responsive">

            <table class="dashboard-table user-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="userTableBody">
                    <?= $rowsHtml ?>
                </tbody>

            </table>

        </div>

        <div id="userSearchLoading" class="search-loading" style="display: none;">
            Memuat data...
        </div>

        <div id="userPagination">
            <?= $paginationHtml ?>
        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>