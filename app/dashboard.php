<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

// Informasi pengguna yang sedang login
$user = $_SESSION['user'];

$pageTitle = 'Dashboard';
$pageDescription = 'Ringkasan informasi inventory perangkat jaringan.';
$extraScripts = ['/netinventory/assets/js/dashboard.js?v=3'];

// Mengambil jumlah seluruh perangkat
$totalDevices = (int)$pdo->query("
    SELECT COUNT(*) FROM devices
")->fetchColumn();

// Mengambil jumlah perangkat aktif
$totalActive = (int)$pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Aktif'
")->fetchColumn();

// Mengambil jumlah perangkat maintenance
$totalMaintenance = (int)$pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Maintenance'
")->fetchColumn();

// Mengambil jumlah perangkat tidak aktif
$totalInactive = (int)$pdo->query("
    SELECT COUNT(*) FROM devices
    WHERE status = 'Tidak Aktif'
")->fetchColumn();

// Helper distribusi perangkat per kolom (maksimal 5 bar total, whitelist aman)
function buildDistributionData(PDO $pdo, $column, $maxBars = 5)
{
    $allowedColumns = ['lokasi', 'merek', 'jenis'];
    if (!in_array($column, $allowedColumns, true)) {
        return [];
    }

    $expr = "COALESCE(NULLIF(TRIM({$column}), ''), 'Lainnya')";
    $stmt = $pdo->query("
        SELECT
            {$expr} AS kategori,
            COUNT(*) AS jumlah
        FROM devices
        GROUP BY {$expr}
        ORDER BY jumlah DESC, kategori ASC
    ");

    $regularItems = [];
    $lainnyaCount = 0;

    foreach ($stmt->fetchAll() as $row) {
        $kategori = (string)$row['kategori'];
        $jumlah = (int)$row['jumlah'];

        if (strtolower($kategori) === 'lainnya') {
            $lainnyaCount += $jumlah;
            continue;
        }

        $regularItems[] = [
            'label' => $kategori,
            'value' => $jumlah,
            'isOther' => false,
        ];
    }

    // Jika total kategori (termasuk Lainnya) tidak lebih dari batas, tampilkan apa adanya
    $needsOtherBucket = $lainnyaCount > 0 || count($regularItems) > $maxBars;
    if (!$needsOtherBucket) {
        return $regularItems;
    }

    $topLimit = max(0, $maxBars - 1);
    $result = array_slice($regularItems, 0, $topLimit);

    foreach (array_slice($regularItems, $topLimit) as $item) {
        $lainnyaCount += $item['value'];
    }

    if ($lainnyaCount > 0) {
        $result[] = [
            'label' => 'Lainnya',
            'value' => $lainnyaCount,
            'isOther' => true,
        ];
    }

    return $result;
}

// Data grafik 1: Distribusi Perangkat (default: Lokasi, maksimal 5 bar)
$distributionData = [
    'lokasi' => buildDistributionData($pdo, 'lokasi', 5),
    'merek' => buildDistributionData($pdo, 'merek', 5),
    'jenis' => buildDistributionData($pdo, 'jenis', 5),
];

// Data grafik 2: Status Perangkat
$statusChartData = [
    ['label' => 'Aktif', 'value' => $totalActive, 'color' => '#16a34a'],
    ['label' => 'Maintenance', 'value' => $totalMaintenance, 'color' => '#d97706'],
    ['label' => 'Tidak Aktif', 'value' => $totalInactive, 'color' => '#dc2626'],
];

$otherStatusCount = max(0, $totalDevices - ($totalActive + $totalMaintenance + $totalInactive));
if ($otherStatusCount > 0) {
    $statusChartData[] = ['label' => 'Lainnya', 'value' => $otherStatusCount, 'color' => '#64748b'];
}

$dashboardChartPayload = json_encode([
    'totalDevices' => $totalDevices,
    'distributions' => $distributionData,
    'status' => $statusChartData,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';

// Mengambil lima perangkat terbaru
$recentDevices = $pdo->query("
    SELECT *
    FROM devices
    ORDER BY created_at DESC, id DESC
    LIMIT 5
")->fetchAll();

// Mengambil lima aktivitas terbaru
$recentActivities = $pdo->query("
    SELECT
        activity_logs.*,
        users.nama AS nama_user
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
    ORDER BY activity_logs.created_at DESC, activity_logs.id DESC
    LIMIT 5
")->fetchAll();

// Fungsi untuk mengamankan output
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
require __DIR__ . '/includes/topbar.php';
?>

<!-- CONTENT -->
<section class="dashboard-content">

    <div class="welcome-section">
        <div>
            <h2>Selamat datang, <?= e($user['nama']) ?>!</h2>

            <p>
                Berikut adalah ringkasan data perangkat jaringan
                yang terdaftar di NetInventory.
            </p>
        </div>

        <div class="welcome-date">
            <?= date('d F Y') ?>
        </div>
    </div>


    <!-- STATISTIK PERANGKAT -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-info">
                <p>Total Perangkat</p>
                <h3><?= number_format($totalDevices) ?></h3>
                <span>Seluruh perangkat terdaftar</span>
            </div>

            <div class="stat-icon total-icon">▣</div>
        </div>


        <div class="stat-card">
            <div class="stat-info">
                <p>Perangkat Aktif</p>
                <h3><?= number_format($totalActive) ?></h3>
                <span>Perangkat beroperasi</span>
            </div>

            <div class="stat-icon active-icon">✓</div>
        </div>


        <div class="stat-card">
            <div class="stat-info">
                <p>Maintenance</p>
                <h3><?= number_format($totalMaintenance) ?></h3>
                <span>Perangkat dalam perawatan</span>
            </div>

            <div class="stat-icon maintenance-icon">⚙</div>
        </div>


        <div class="stat-card">
            <div class="stat-info">
                <p>Tidak Aktif</p>
                <h3><?= number_format($totalInactive) ?></h3>
                <span>Perangkat tidak beroperasi</span>
            </div>

            <div class="stat-icon inactive-icon">!</div>
        </div>

    </div>


    <!-- GRAFIK RINGKASAN -->
    <div class="charts-grid">

        <div class="content-card chart-card">
            <div class="card-heading chart-card-heading">
                <div>
                    <h3>Distribusi Perangkat</h3>
                    <p id="distributionSubtitle">Sebaran perangkat berdasarkan lokasi.</p>
                </div>

                <div class="chart-tabs" role="tablist" aria-label="Kategori distribusi perangkat">
                    <button type="button" class="chart-tab is-active" data-chart-key="lokasi" aria-pressed="true">Lokasi</button>
                    <button type="button" class="chart-tab" data-chart-key="merek" aria-pressed="false">Merek</button>
                    <button type="button" class="chart-tab" data-chart-key="jenis" aria-pressed="false">Jenis</button>
                </div>
            </div>

            <div id="distributionChart" class="chart-body"></div>
        </div>

        <div class="content-card chart-card">
            <div class="card-heading chart-card-heading">
                <div>
                    <h3>Status Perangkat</h3>
                    <p>Perbandingan kondisi perangkat.</p>
                </div>
            </div>

            <div id="statusChart" class="chart-body"></div>
        </div>

    </div>


    <!-- TABEL PERANGKAT TERBARU -->
    <div class="content-card">

        <div class="card-heading">
            <div>
                <h3>Perangkat Terbaru</h3>
                <p>Lima perangkat yang terakhir ditambahkan.</p>
            </div>

            <a href="/netinventory/app/devices/index.php" class="view-all">
                Lihat Semua →
            </a>
        </div>


        <div class="table-responsive">

            <table class="dashboard-table">

                <thead>
                    <tr>
                        <th>Nama Perangkat</th>
                        <th>Jenis</th>
                        <th>Merek</th>
                        <th>IP Address</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recentDevices) > 0): ?>

                        <?php foreach ($recentDevices as $device): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e($device['nama_perangkat']) ?>
                                    </strong>
                                </td>

                                <td><?= e($device['jenis']) ?></td>

                                <td><?= e($device['merek']) ?></td>

                                <td>
                                    <?= e($device['ip_address'] ?: '-') ?>
                                </td>

                                <td><?= e($device['lokasi']) ?></td>

                                <td>
                                    <span class="status-badge status-<?= e(strtolower(str_replace(' ', '-', $device['status'] ?? ''))) ?>">
                                        <?= e($device['status']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                Belum ada data perangkat.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- AKTIVITAS TERBARU -->
    <div class="content-card activity-card">

        <div class="card-heading">
            <div>
                <h3>Aktivitas Terbaru</h3>
                <p>Riwayat aktivitas pengguna di dalam sistem.</p>
            </div>

            <a href="/netinventory/app/logs/index.php" class="view-all">
                Lihat Semua →
            </a>
        </div>


        <div class="activity-list">

            <?php if (count($recentActivities) > 0): ?>

                <?php foreach ($recentActivities as $activity): ?>

                    <div class="activity-item">

                        <div class="activity-indicator"></div>

                        <div class="activity-details">

                            <strong>
                                <?= e($activity['nama_user'] ?? 'Pengguna tidak diketahui') ?>
                            </strong>

                            <p>
                                <?= e($activity['description']) ?>
                            </p>

                            <span>
                                <?= e($activity['activity']) ?>
                                ·
                                <?php
                                $activityTime = !empty($activity['created_at'])
                                    ? strtotime($activity['created_at'])
                                    : false;
                                echo $activityTime ? date('d/m/Y H:i', $activityTime) : '-';
                                ?>
                            </span>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    Belum ada aktivitas yang tercatat.
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<script type="application/json" id="dashboardChartData">
    <?= $dashboardChartPayload ?>
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>