document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('form[data-live-search]');

    forms.forEach(function (form) {
        const keywordInput = form.querySelector('.search-box input[type="text"]');
        const searchBox = form.querySelector('.search-box');
        const clearBtn = form.querySelector('.search-clear-btn');
        const fieldSelect = form.querySelector('.search-field-select');

        const bodyEl = form.dataset.targetBody ? document.querySelector(form.dataset.targetBody) : null;
        const paginationEl = form.dataset.targetPagination ? document.querySelector(form.dataset.targetPagination) : null;
        const totalEl = form.dataset.targetTotal ? document.querySelector(form.dataset.targetTotal) : null;
        const loadingEl = form.dataset.targetLoading ? document.querySelector(form.dataset.targetLoading) : null;

        if (!keywordInput || !bodyEl) {
            return;
        }

        const liveUrl = form.dataset.liveUrl || form.getAttribute('action') || window.location.pathname;
        const actionUrl = new URL(form.getAttribute('action') || window.location.pathname, window.location.origin);
        const keywordParam = form.dataset.keywordParam || 'search';
        const fieldParam = form.dataset.fieldParam || 'field';
        const defaultField = form.dataset.defaultField || 'all';
        const defaultLimit = parseInt(form.dataset.defaultLimit || '10', 10) || 10;

        const initialParams = new URLSearchParams(window.location.search);
        const initialLimitEl = paginationEl ? paginationEl.querySelector('select[name="limit"]') : null;
        let currentLimit = parseInt(
            initialParams.get('limit') || (initialLimitEl ? initialLimitEl.value : defaultLimit),
            10
        ) || defaultLimit;

        let debounceTimer = null;
        let currentController = null;

        function syncClearIcon() {
            if (searchBox) {
                searchBox.classList.toggle('has-value', keywordInput.value.length > 0);
            }
        }

        function readActiveLimit() {
            const activeSelect = paginationEl ? paginationEl.querySelector('select[name="limit"]') : null;
            if (activeSelect) {
                currentLimit = parseInt(activeSelect.value, 10) || currentLimit;
            }
            return currentLimit;
        }

        function fetchResults() {
            const keyword = keywordInput.value.trim();
            const field = fieldSelect ? fieldSelect.value : defaultField;
            const limit = readActiveLimit();

            if (currentController) {
                currentController.abort();
            }

            const controller = new AbortController();
            currentController = controller;

            if (loadingEl) {
                loadingEl.style.display = 'block';
            }

            const requestParams = new URLSearchParams();
            requestParams.set('ajax', '1');
            requestParams.set('page', '1');

            if (keyword !== '') {
                requestParams.set(keywordParam, keyword);
            }

            if (field !== defaultField) {
                requestParams.set(fieldParam, field);
            }

            if (limit !== defaultLimit) {
                requestParams.set('limit', String(limit));
            }

            const separator = liveUrl.includes('?') ? '&' : '?';

            fetch(liveUrl + separator + requestParams.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            })
                .then(function (response) {
                    if (response.redirected) {
                        window.location.href = response.url;
                        return null;
                    }

                    const contentType = response.headers.get('content-type') || '';
                    if (!response.ok || !contentType.includes('application/json')) {
                        throw new Error('Gagal mengambil data pencarian.');
                    }

                    return response.json();
                })
                .then(function (data) {
                    if (!data) {
                        return;
                    }

                    bodyEl.innerHTML = data.rows;

                    if (paginationEl) {
                        paginationEl.innerHTML = data.pagination;
                    }

                    if (totalEl && typeof data.totalText === 'string') {
                        totalEl.textContent = data.totalText;
                    }

                    // Perbarui URL tanpa parameter ajax & page
                    const browserParams = new URLSearchParams();

                    if (keyword !== '') {
                        browserParams.set(keywordParam, keyword);
                    }

                    if (field !== defaultField) {
                        browserParams.set(fieldParam, field);
                    }

                    if (Number(data.limit) !== defaultLimit) {
                        browserParams.set('limit', String(data.limit));
                    }

                    const queryString = browserParams.toString();
                    window.history.replaceState(
                        {},
                        '',
                        actionUrl.pathname + (queryString ? '?' + queryString : '')
                    );
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                    }
                })
                .finally(function () {
                    if (currentController === controller) {
                        if (loadingEl) {
                            loadingEl.style.display = 'none';
                        }
                        currentController = null;
                    }
                });
        }

        function runSearch(immediate) {
            clearTimeout(debounceTimer);

            if (immediate) {
                fetchResults();
            } else {
                debounceTimer = setTimeout(fetchResults, 200);
            }
        }

        keywordInput.addEventListener('input', function () {
            syncClearIcon();
            runSearch(keywordInput.value.length === 0);
        });

        keywordInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && keywordInput.value.length > 0) {
                event.preventDefault();
                keywordInput.value = '';
                syncClearIcon();
                runSearch(true);
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                keywordInput.value = '';
                syncClearIcon();
                keywordInput.focus();
                runSearch(true);
            });
        }

        if (fieldSelect) {
            fieldSelect.addEventListener('change', function () {
                if (keywordInput.value.trim() !== '') {
                    runSearch(true);
                }
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            runSearch(true);
        });

        syncClearIcon();
    });
});