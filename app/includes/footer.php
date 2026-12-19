<?php

/** @var array<int, string> $extraScripts */
if (!isset($extraScripts) || !is_array($extraScripts)) {
    $extraScripts = [];
}
?>

<!-- FOOTER -->
<footer class="dashboard-footer">
    &copy; <?= date('Y') ?> NetInventory. All rights reserved.
</footer>

</main>

</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="confirmModal" class="modal-overlay" aria-hidden="true">
    <div
        class="modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirmModalTitle"
        aria-describedby="confirmModalMessage">

        <div id="confirmModalIcon" class="modal-icon" aria-hidden="true">!</div>

        <h3 id="confirmModalTitle">Konfirmasi Hapus</h3>
        <p id="confirmModalMessage">Apakah Anda yakin ingin menghapus data ini?</p>

        <div class="modal-actions">
            <button type="button" id="confirmModalCancel" class="btn-secondary">
                Batal
            </button>
            <button type="button" id="confirmModalOk" class="btn-danger">
                Ya, Hapus
            </button>
        </div>

    </div>
</div>

<script src="/netinventory/assets/js/app.js?v=5"></script>

<?php foreach ($extraScripts as $script): ?>
    <script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endforeach; ?>

</body>

</html>