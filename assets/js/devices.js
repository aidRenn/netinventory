
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('deviceSearch');
    const tableBody = document.getElementById('deviceTableBody');
    const loading = document.getElementById('searchLoading');

    if (!searchInput || !tableBody) {
        return;
    }

    let searchTimeout = null;
    let currentController = null;

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimeout);

        searchTimeout = setTimeout(function () {

            const keyword = searchInput.value.trim();

            // Batalkan pencarian sebelumnya jika masih berjalan
            if (currentController) {
                currentController.abort();
            }

            currentController = new AbortController();

            loading.style.display = 'block';

            fetch(
                'search.php?keyword=' + encodeURIComponent(keyword),
                {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: currentController.signal
                }
            )

            .then(function (response) {

                if (!response.ok) {
                    throw new Error('Gagal mengambil data perangkat.');
                }

                return response.text();

            })

            .then(function (html) {

                tableBody.innerHTML = html;

            })

            .catch(function (error) {

                if (error.name !== 'AbortError') {
                    console.error(error);
                    alert('Terjadi kesalahan saat mencari perangkat.');
                }

            })

            .finally(function () {

                loading.style.display = 'none';

            });

        }, 300);

    });

});
