const SEARCH_DEBOUNCE_MS = 350;

function filterUrl(form) {
    const url = new URL(form.action, window.location.origin);
    const formData = new FormData(form);

    formData.forEach((value, key) => {
        const normalizedValue = String(value).trim();

        if (normalizedValue) url.searchParams.set(key, normalizedValue);
    });

    return url;
}

function resultCountLabel(count) {
    return `พบ ${new Intl.NumberFormat('th-TH').format(count)} รายการ`;
}

export function initPersonnelIndexes() {
    document.querySelectorAll('[data-personnel-index]').forEach((root) => {
        const form = root.querySelector('[data-personnel-filter-form]');
        const searchInput = root.querySelector('[data-personnel-search-input]');
        const filterInputs = [...root.querySelectorAll('[data-personnel-filter-select]')];
        const clearSearchButton = root.querySelector('[data-clear-personnel-search]');
        const clearFiltersButton = root.querySelector('[data-clear-personnel-filters]');
        const searchStatus = root.querySelector('[data-personnel-search-status]');
        let results = root.querySelector('[data-personnel-results]');
        let debounceTimer = null;
        let activeRequest = null;

        if (!form || !searchInput || filterInputs.length === 0 || !results) return;

        const updateFilterActions = () => {
            const hasSearch = searchInput.value.trim() !== '';
            const hasFilters = hasSearch || filterInputs.some((input) => input.value !== '');

            clearSearchButton?.classList.toggle('d-none', !hasSearch);
            clearFiltersButton?.classList.toggle('d-none', !hasFilters);
        };

        const setLoading = (loading) => {
            root.classList.toggle('is-loading', loading);
            results.setAttribute('aria-busy', loading ? 'true' : 'false');

            if (loading && searchStatus) searchStatus.textContent = 'กำลังค้นหา...';
        };

        const bindPagination = (loadResults) => {
            results.querySelectorAll('[data-personnel-pagination] a[href]').forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

                    event.preventDefault();
                    loadResults(new URL(link.href), 'push');
                });
            });
        };

        const loadResults = async (url, historyMode = 'replace') => {
            activeRequest?.abort();

            const request = new AbortController();
            activeRequest = request;
            setLoading(true);

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: request.signal,
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
                const incomingResults = documentFragment.querySelector('[data-personnel-results]');

                if (!incomingResults) {
                    window.location.assign(url);
                    return;
                }

                results.replaceWith(incomingResults);
                results = incomingResults;
                bindPagination(loadResults);

                if (historyMode === 'push') {
                    window.history.pushState({}, '', url);
                } else if (historyMode === 'replace') {
                    window.history.replaceState({}, '', url);
                }

                const count = Number.parseInt(results.dataset.resultCount || '0', 10);
                if (searchStatus) searchStatus.textContent = resultCountLabel(count);
            } catch (error) {
                if (error.name !== 'AbortError' && searchStatus) {
                    searchStatus.textContent = 'ไม่สามารถโหลดผลการค้นหาได้';
                }
            } finally {
                if (activeRequest === request) {
                    activeRequest = null;
                    setLoading(false);
                }
            }
        };

        const runFilter = () => {
            window.clearTimeout(debounceTimer);
            searchInput.value = searchInput.value.replace(/[%_]/g, '').slice(0, 100).trim();
            updateFilterActions();
            loadResults(filterUrl(form));
        };

        const scheduleFilter = () => {
            window.clearTimeout(debounceTimer);
            activeRequest?.abort();
            updateFilterActions();
            if (searchStatus) searchStatus.textContent = 'กำลังเตรียมผลการค้นหา...';
            debounceTimer = window.setTimeout(runFilter, SEARCH_DEBOUNCE_MS);
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            runFilter();
        });
        searchInput.addEventListener('input', (event) => {
            if (!event.isComposing) scheduleFilter();
        });
        searchInput.addEventListener('compositionend', scheduleFilter);
        filterInputs.forEach((input) => input.addEventListener('change', runFilter));

        clearSearchButton?.addEventListener('click', () => {
            searchInput.value = '';
            searchInput.focus();
            runFilter();
        });

        clearFiltersButton?.addEventListener('click', () => {
            searchInput.value = '';
            filterInputs.forEach((input) => {
                input.value = '';
            });
            searchInput.focus();
            runFilter();
        });

        window.addEventListener('popstate', () => {
            const url = new URL(window.location.href);

            window.clearTimeout(debounceTimer);
            searchInput.value = url.searchParams.get('q') || '';
            filterInputs.forEach((input) => {
                input.value = url.searchParams.get(input.name) || '';
            });
            updateFilterActions();
            loadResults(url, 'none');
        });

        updateFilterActions();
        bindPagination(loadResults);
    });
}
