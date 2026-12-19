<?php

/** @var array<int, array<string, mixed>> $devices */
/** @var string $emptyMessage */
if (!isset($devices)) {
    $devices = [];
}
if (!isset($emptyMessage)) {
    $emptyMessage = 'Belum ada data perangkat.';
}
?>
<?php if ($devices): ?>
    <?php foreach ($devices as $index => $device): ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <td><strong><?= e($device['nama_perangkat']) ?></strong></td>
            <td><?= e($device['jenis']) ?></td>
            <td><?= e($device['merek']) ?></td>
            <td><?= e($device['ip_address'] ?: '-') ?></td>
            <td><?= e($device['lokasi']) ?></td>
            <td>
                <span class="status-badge <?= e(status_badge_class($device['status'])) ?>">
                    <?= e($device['status']) ?>
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <a href="<?= e(url('/app/devices/edit.php?id=' . (int) $device['id'])) ?>" class="btn-edit">Edit</a>

                    <form
                        action="<?= e(url('/app/devices/delete.php')) ?>"
                        method="POST"
                        data-confirm-delete
                        data-item-name="perangkat <?= e($device['nama_perangkat']) ?>">
                        <input type="hidden" name="id" value="<?= (int) $device['id'] ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-delete">Hapus</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="8" class="empty-state"><?= e($emptyMessage) ?></td>
    </tr>
<?php endif; ?>