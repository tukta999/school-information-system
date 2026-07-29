const DEFAULT_DEBOUNCE_MS = 320;
const thaiNumber = new Intl.NumberFormat('th-TH');

function formUrl(form) {
    const actionUrl = new URL(form.action, window.location.href);
    const currentUrl = new URL(window.location.href);
    const url = currentUrl.pathname === actionUrl.pathname ? currentUrl : actionUrl;
    const formData = new FormData(form);
    const fieldNames = new Set();

    Array.from(form.elements).forEach((element) => {
        if (element.name) fieldNames.add(element.name);
    });
    fieldNames.forEach((name) => url.searchParams.delete(name));

    formData.forEach((value, key) => {
        if (value instanceof File) return;

        const normalizedValue = String(value).trim();
        if (normalizedValue !== '') url.searchParams.append(key, normalizedValue);
    });

    url.searchParams.delete('page');
    url.hash = '';

    return url;
}

function isPlainNavigation(event, link) {
    return event.button === 0
        && !event.ctrlKey
        && !event.metaKey
        && !event.shiftKey
        && !event.altKey
        && !link.target
        && !link.hasAttribute('download');
}

class LiveFilter {
    constructor(root) {
        this.root = root;
        this.form = root.querySelector('[data-live-filter-form]');
        this.resultsId = root.dataset.liveFilterResults;
        this.results = this.resultsId ? document.getElementById(this.resultsId) : null;
        this.queryInputs = [...root.querySelectorAll('[data-live-filter-query]')];
        this.primaryQueryInputs = [...root.querySelectorAll('[data-live-filter-primary-query]')];
        this.filterControls = [...root.querySelectorAll('[data-live-filter-control]')];
        this.clearQueryButton = root.querySelector('[data-live-filter-clear-query]');
        this.clearButton = root.querySelector('[data-live-filter-clear]');
        this.status = root.querySelector('[data-live-filter-status]');
        this.syncedLinks = [...root.querySelectorAll('[data-live-filter-sync-url]')];
        this.debounceMs = Number.parseInt(root.dataset.liveFilterDebounce || '', 10)
            || DEFAULT_DEBOUNCE_MS;
        this.activeRequest = null;
        this.debounceTimer = null;

        if (!this.form || !this.results) return;

        if (this.primaryQueryInputs.length === 0 && this.queryInputs[0]) {
            this.primaryQueryInputs = [this.queryInputs[0]];
        }

        this.bindEvents();
        this.syncControls();
        this.syncLinkedUrls(new URL(window.location.href));
        this.showResultCount();
    }

    bindEvents() {
        this.form.addEventListener('submit', (event) => {
            event.preventDefault();
            this.load(formUrl(this.form), { historyMode: 'replace' });
        });

        this.queryInputs.forEach((input) => {
            input.addEventListener('input', (event) => {
                if (event.isComposing) return;
                this.scheduleLoad();
            });
            input.addEventListener('compositionend', () => this.scheduleLoad());
        });

        this.filterControls.forEach((control) => {
            control.addEventListener('change', () => {
                this.cancelScheduledLoad();
                this.syncControls();
                this.load(formUrl(this.form), { historyMode: 'replace' });
            });
        });

        this.clearQueryButton?.addEventListener('click', () => {
            this.primaryQueryInputs.forEach((input) => {
                input.value = '';
            });
            this.primaryQueryInputs[0]?.focus();
            this.cancelScheduledLoad();
            this.syncControls();
            this.load(formUrl(this.form), { historyMode: 'replace' });
        });

        this.clearButton?.addEventListener('click', () => {
            Array.from(this.form.elements).forEach((element) => {
                if (!element.name || ['submit', 'button'].includes(element.type)) return;

                const defaultValue = element.dataset.liveFilterDefault || '';
                if (element.type === 'checkbox' || element.type === 'radio') {
                    element.checked = element.value === defaultValue;
                } else {
                    element.value = defaultValue;
                }
            });

            this.queryInputs[0]?.focus();
            this.cancelScheduledLoad();
            this.syncControls();
            this.load(formUrl(this.form), { historyMode: 'replace' });
        });

        this.root.addEventListener('click', (event) => {
            const link = event.target instanceof Element
                ? event.target.closest('.pagination a[href], a[data-live-filter-link][href]')
                : null;

            if (!link || !this.results.contains(link) || !isPlainNavigation(event, link)) return;

            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin || url.pathname !== new URL(this.form.action).pathname) return;

            event.preventDefault();
            this.cancelScheduledLoad();
            this.load(url, { historyMode: 'push', scrollToResults: true });
        });

        window.addEventListener('popstate', () => {
            const url = new URL(window.location.href);
            this.cancelScheduledLoad();
            this.syncFormFromUrl(url);
            this.load(url, { historyMode: 'none' });
        });
    }

    scheduleLoad() {
        this.cancelScheduledLoad();
        this.abortActiveRequest();
        this.syncControls();
        this.setStatus('กำลังเตรียมผลการค้นหา...');
        this.debounceTimer = window.setTimeout(() => {
            this.debounceTimer = null;
            this.load(formUrl(this.form), { historyMode: 'replace' });
        }, this.debounceMs);
    }

    cancelScheduledLoad() {
        window.clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
    }

    abortActiveRequest() {
        if (!this.activeRequest) return;

        const request = this.activeRequest;
        this.activeRequest = null;
        request.abort();
        this.setLoading(false);
    }

    syncControls() {
        const primaryHasValue = this.primaryQueryInputs.some((input) => input.value.trim() !== '');
        const hasActiveFilter = [...this.queryInputs, ...this.filterControls].some((element) => {
            const defaultValue = element.dataset.liveFilterDefault || '';
            return String(element.value).trim() !== defaultValue;
        });

        this.clearQueryButton?.classList.toggle('d-none', !primaryHasValue);
        this.clearButton?.classList.toggle('d-none', !hasActiveFilter);
    }

    syncFormFromUrl(url) {
        Array.from(this.form.elements).forEach((element) => {
            if (!element.name || ['submit', 'button'].includes(element.type)) return;

            const value = url.searchParams.has(element.name)
                ? url.searchParams.get(element.name)
                : (element.dataset.liveFilterDefault || '');

            if (element.type === 'checkbox' || element.type === 'radio') {
                element.checked = element.value === value;
            } else if (!element.options || [...element.options].some((option) => option.value === value)) {
                element.value = value;
            }
        });

        this.syncControls();
    }

    syncLinkedUrls(filterUrl) {
        this.syncedLinks.forEach((link) => {
            const target = new URL(link.dataset.liveFilterSyncUrl, window.location.href);
            const clearedParameters = new Set();

            filterUrl.searchParams.forEach((value, key) => {
                if (key === 'page') return;

                if (!clearedParameters.has(key)) {
                    target.searchParams.delete(key);
                    clearedParameters.add(key);
                }
                target.searchParams.append(key, value);
            });
            link.href = target.toString();
        });
    }

    setLoading(loading) {
        this.root.classList.toggle('is-loading', loading);
        this.results.setAttribute('aria-busy', loading ? 'true' : 'false');
    }

    setStatus(message, isError = false) {
        if (!this.status) return;

        this.status.textContent = message;
        this.status.classList.toggle('text-danger', isError);
        this.status.classList.toggle('text-muted', !isError);
    }

    showResultCount() {
        const count = Number.parseInt(this.results.dataset.resultCount || '0', 10);

        if (!Number.isFinite(count)) {
            this.setStatus('');
            return;
        }

        this.setStatus(count > 0 ? `พบ ${thaiNumber.format(count)} รายการ` : 'ไม่พบรายการที่ตรงกับตัวกรอง');
    }

    async load(url, { historyMode = 'replace', scrollToResults = false } = {}) {
        this.abortActiveRequest();

        const request = new AbortController();
        this.activeRequest = request;
        this.setLoading(true);
        this.setStatus('กำลังค้นหา...');

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: request.signal,
            });

            if (response.redirected && new URL(response.url).pathname !== url.pathname) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const incomingDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incomingResults = incomingDocument.getElementById(this.resultsId);

            if (!incomingResults) {
                window.location.assign(url);
                return;
            }

            this.results.replaceWith(incomingResults);
            this.results = incomingResults;

            if (historyMode === 'push') {
                window.history.pushState({}, '', url);
            } else if (historyMode === 'replace') {
                window.history.replaceState({}, '', url);
            }

            this.syncLinkedUrls(url);
            this.showResultCount();

            if (scrollToResults) {
                this.results.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.setStatus('ไม่สามารถโหลดผลการค้นหาได้ กรุณาลองอีกครั้ง', true);
            }
        } finally {
            if (this.activeRequest === request) {
                this.activeRequest = null;
                this.setLoading(false);
            }
        }
    }
}

export function initLiveFilters() {
    document.querySelectorAll('[data-live-filter]').forEach((root) => new LiveFilter(root));
}
