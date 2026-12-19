document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    const modal = document.getElementById('confirmModal');
    const modalIcon = document.getElementById('confirmModalIcon');
    const modalTitle = document.getElementById('confirmModalTitle');
    const modalMessage = document.getElementById('confirmModalMessage');
    const cancelBtn = document.getElementById('confirmModalCancel');
    const okBtn = document.getElementById('confirmModalOk');

    let pendingForm = null;
    let pendingUrl = null;
    let lastFocused = null;

    function showModal() {
        lastFocused = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        cancelBtn.focus();
    }

    function openDeleteModal(form) {
        const title = form.getAttribute('data-confirm-title') || 'Konfirmasi Hapus';
        const itemType = form.getAttribute('data-item-type') || 'data';
        const itemName = form.getAttribute('data-item-name') || '';

        modal.classList.remove('is-logout');
        if (modalIcon) {
            modalIcon.textContent = '!';
        }

        modalTitle.textContent = title;
        modalMessage.textContent = '';

        if (itemName) {
            modalMessage.appendChild(document.createTextNode('Yakin ingin menghapus ' + itemType + ' '));
            const strong = document.createElement('strong');
            strong.textContent = itemName;
            modalMessage.appendChild(strong);
            modalMessage.appendChild(document.createTextNode('? Tindakan ini tidak dapat dibatalkan.'));
        } else {
            modalMessage.textContent = 'Yakin ingin menghapus ' + itemType + ' ini? Tindakan ini tidak dapat dibatalkan.';
        }

        okBtn.textContent = form.getAttribute('data-confirm-ok') || 'Ya, Hapus';

        pendingForm = form;
        pendingUrl = null;
        showModal();
    }

    function openLogoutModal(link) {
        const title = link.getAttribute('data-confirm-title') || 'Konfirmasi Keluar';
        const message = link.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin keluar dari sistem NetInventory?';

        modal.classList.add('is-logout');
        if (modalIcon) {
            modalIcon.textContent = '↪';
        }

        modalTitle.textContent = title;
        modalMessage.textContent = message;
        okBtn.textContent = link.getAttribute('data-confirm-ok') || 'Ya, Keluar';

        pendingForm = null;
        pendingUrl = link.href;
        showModal();
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        pendingForm = null;
        pendingUrl = null;

        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
            lastFocused = null;
        }
    }

    function hasModalElements() {
        return Boolean(modal && modalTitle && modalMessage && cancelBtn && okBtn);
    }

    // 1. Tangkap aksi Hapus (Perangkat & Pengguna, termasuk hasil live search)
    document.addEventListener('submit', function (event) {
        const form = event.target.closest && event.target.closest('form[data-confirm-delete]');
        if (!form) {
            return;
        }

        event.preventDefault();

        if (!hasModalElements()) {
            console.error('Elemen modal konfirmasi tidak lengkap di footer.php');
            alert('Modal konfirmasi belum terbaca. Penghapusan dibatalkan.');
            return;
        }

        openDeleteModal(form);
    });

    // 2. Tangkap aksi Logout di sidebar
    document.addEventListener('click', function (event) {
        const link = event.target.closest && event.target.closest('a[data-confirm-logout]');
        if (!link) {
            return;
        }

        // Biarkan Ctrl+klik / klik tengah tetap bekerja normal
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (!hasModalElements()) {
            console.error('Elemen modal konfirmasi tidak lengkap di footer.php');
            alert('Modal konfirmasi belum terbaca. Logout dibatalkan.');
            return;
        }

        openLogoutModal(link);
    });

    if (!hasModalElements()) {
        return;
    }

    okBtn.addEventListener('click', function () {
        if (pendingForm) {
            const formToSubmit = pendingForm;
            closeModal();
            formToSubmit.submit();
            return;
        }

        if (pendingUrl) {
            const urlToGo = pendingUrl;
            closeModal();
            window.location.href = urlToGo;
        }
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });
});