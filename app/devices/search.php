<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$keyword = trim($_GET['keyword'] ?? '');

if ($keyword === '') {

    $stmt = $pdo->query("
        SELECT *
        FROM devices
        ORDER BY created_at DESC
    ");
} else {

    // Pencarian berdasarkan awalan (starts-with)
    $stmt = $pdo->prepare("
        SELECT *
        FROM devices
        WHERE
            nama_perangkat LIKE :nama
            OR jenis LIKE :jenis
            OR merek LIKE :merek
            OR ip_address LIKE :ip
            OR lokasi LIKE :lokasi
        ORDER BY created_at DESC
    ");

    $prefix = $keyword . '%';

    $stmt->execute([
        'nama' => $prefix,
        'jenis' => $prefix,
        'merek' => $prefix,
        'ip' => $prefix,
        'lokasi' => $prefix
    ]);
}

$devices = $stmt->fetchAll();

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (count($devices) > 0):

    foreach ($devices as $index => $device):

?>

        <tr>

            <td><?= $index + 1 ?></td>

            <td>
                <strong><?= e($device['nama_perangkat']) ?></strong>
            </td>

            <td><?= e($device['jenis']) ?></td>

            <td><?= e($device['merek']) ?></td>

            <td><?= e($device['ip_address'] ?: '-') ?></td>

            <td><?= e($device['lokasi']) ?></td>

            <td>

                <span class="status-badge <?=
                                            $device['status'] === 'Aktif'
                                                ? 'status-active'
                                                : ($device['status'] === 'Maintenance'
                                                    ? 'status-maintenance'
                                                    : 'status-inactive')
                                            ?>">
                    <?= e($device['status']) ?>
                </span>

            </td>

            <td>

                <div class="action-buttons">

                    <a
                        href="edit.php?id=<?= (int)$device['id'] ?>"
                        class="btn-edit">
                        Edit
                    </a>

                    <form
                        action="delete.php"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus perangkat ini?')">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$device['id'] ?>">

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
        <td colspan="8" class="empty-data">
            Data perangkat tidak ditemukan.
        </td>
    </tr>

<?php endif; ?>