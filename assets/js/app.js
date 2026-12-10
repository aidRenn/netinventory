document.addEventListener("DOMContentLoaded", function () {
    const sidebarToggle = document.getElementById("sidebarToggle");
    const sidebar = document.getElementById("appSidebar");

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener("click", function () {
            sidebar.classList.toggle("show");
        });
    }

    const deleteForms = document.querySelectorAll("form[data-confirm-delete]");
    deleteForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const targetName = form.getAttribute("data-item-name") || "data ini";
            const confirmed = window.confirm("Yakin ingin menghapus " + targetName + "?");
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
});