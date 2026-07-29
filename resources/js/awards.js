function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

function renderPagination(container, meta, onPageClick) {
    if (!container) return;

    container.innerHTML = '';
    if (!meta || meta.last_page <= 1) {
        container.classList.add('d-none');
        return;
    }

    container.classList.remove('d-none');

    const currentPage = Number(meta.current_page) || 1;
    const lastPage = Number(meta.last_page) || 1;
    const pageNumbers = [...new Set([
        1,
        lastPage,
        currentPage - 1,
        currentPage,
        currentPage + 1,
    ].filter((page) => page >= 1 && page <= lastPage))].sort((a, b) => a - b);

    const appendButton = ({ label, page, icon, active = false, disabled = false }) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `btn btn-sm ${active ? 'btn-primary' : 'btn-outline-secondary'}`;
        btn.setAttribute('aria-label', label);
        btn.disabled = disabled;

        if (active) btn.setAttribute('aria-current', 'page');
        if (icon) {
            const iconElement = document.createElement('i');
            iconElement.className = `bi ${icon}`;
            iconElement.setAttribute('aria-hidden', 'true');
            btn.appendChild(iconElement);
        } else {
            btn.textContent = String(page);
        }

        if (!active && !disabled) btn.addEventListener('click', () => onPageClick(page));
        container.appendChild(btn);
    };

    appendButton({
        label: 'หน้าก่อนหน้า',
        page: currentPage - 1,
        icon: 'bi-chevron-left',
        disabled: currentPage === 1,
    });

    let previousPage = null;
    pageNumbers.forEach((page) => {
        if (previousPage !== null && page > previousPage + 1) {
            const ellipsis = document.createElement('span');
            ellipsis.className = 'picker-pagination-ellipsis text-muted px-1';
            ellipsis.textContent = '…';
            ellipsis.setAttribute('aria-hidden', 'true');
            container.appendChild(ellipsis);
        }

        appendButton({
            label: `ไปหน้าที่ ${page}`,
            page,
            active: page === currentPage,
        });
        previousPage = page;
    });

    appendButton({
        label: 'หน้าถัดไป',
        page: currentPage + 1,
        icon: 'bi-chevron-right',
        disabled: currentPage === lastPage,
    });
}

function bindPickerSearch(input, clearButton, onSearch) {
    if (!input) return;

    const scheduleSearch = debounce(onSearch, 300);
    const syncClearButton = () => {
        clearButton?.classList.toggle('d-none', input.value.trim() === '');
    };

    input.addEventListener('input', (event) => {
        syncClearButton();
        if (!event.isComposing) scheduleSearch();
    });
    input.addEventListener('compositionend', () => {
        syncClearButton();
        scheduleSearch();
    });
    clearButton?.addEventListener('click', () => {
        input.value = '';
        input.focus();
        syncClearButton();
        onSearch();
    });

    syncClearButton();
}

function setPickerLoading(results, loading) {
    results?.classList.toggle('is-loading', loading);
    results?.setAttribute('aria-busy', loading ? 'true' : 'false');
}
function studentLabel(item) {
    return `${item.student_code} - ${item.prefix}${item.first_name} ${item.last_name} (${item.class_code} เลขที่ ${item.student_number})`;
}

function personnelLabel(item) {
    return `${item.prefix}${item.first_name} ${item.last_name}`;
}

class StudentPicker {
    constructor(root) {
        this.searchUrl = root.dataset.searchStudentsUrl;
        this.yearSelect = document.querySelector(root.dataset.academicYearSelect);
        this.selected = new Map((JSON.parse(root.dataset.initialStudents || '[]')).map((s) => [s.id, s]));
        this.page = 1;

        this.searchInput = document.getElementById('studentPickerSearch');
        this.clearSearchButton = document.getElementById('studentPickerClearSearch');
        this.resultsEl = document.getElementById('studentPickerResults');
        this.paginationEl = document.getElementById('studentPickerPagination');
        this.listEl = document.getElementById('selectedStudentsList');
        this.emptyEl = document.getElementById('selectedStudentsEmpty');
        this.controller = null;

        bindPickerSearch(this.searchInput, this.clearSearchButton, () => this.search(1));
        document.getElementById('studentPickerModal')?.addEventListener('show.bs.modal', () => this.search(1));

        this.renderSelected();
    }
    async search(page) {
        if (!this.searchUrl || !this.resultsEl) {
            return;
        }

        const academicYearId = this.yearSelect ? this.yearSelect.value : '';
        if (!academicYearId) {
            this.controller?.abort();
            this.controller = null;
            this.resultsEl.innerHTML = '<div class="text-muted small p-2">กรุณาเลือกปีการศึกษาก่อนค้นหา</div>';
            renderPagination(this.paginationEl, null, () => {});
            setPickerLoading(this.resultsEl, false);
            return;
        }

        this.controller?.abort();
        const request = new AbortController();
        this.controller = request;
        this.page = page;
        const params = new URLSearchParams({
            academic_year_id: academicYearId,
            q: this.searchInput?.value || '',
            page: String(page),
        });

        setPickerLoading(this.resultsEl, true);

        try {
            const response = await fetch(`${this.searchUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            this.renderResults(data);
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.resultsEl.innerHTML = '<div class="text-danger small p-2">เกิดข้อผิดพลาดในการค้นหา</div>';
                renderPagination(this.paginationEl, null, () => {});
            }
        } finally {
            if (this.controller === request) {
                this.controller = null;
                setPickerLoading(this.resultsEl, false);
            }
        }
    }

    renderResults(data) {
        this.resultsEl.innerHTML = '';

        if (!data.data || data.data.length === 0) {
            this.resultsEl.innerHTML = '<div class="text-muted small p-2">ไม่พบข้อมูล</div>';
        }

        (data.data || []).forEach((item) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';

            const label = document.createElement('span');
            label.className = 'text-start';
            label.textContent = studentLabel(item);
            row.appendChild(label);

            const isSelected = this.selected.has(item.id);
            const badge = document.createElement('span');
            badge.className = `badge ${isSelected ? 'text-bg-success' : 'text-bg-light border'}`;
            badge.textContent = isSelected ? 'เลือกแล้ว' : 'เลือก';
            row.appendChild(badge);

            row.addEventListener('click', () => this.toggle(item));
            this.resultsEl.appendChild(row);
        });

        renderPagination(this.paginationEl, data, (page) => this.search(page));
    }
    toggle(item) {
        if (this.selected.has(item.id)) {
            this.selected.delete(item.id);
        } else {
            this.selected.set(item.id, item);
        }
        this.renderSelected();
        this.search(this.page);
    }

    renderSelected() {
        if (!this.listEl) {
            return;
        }

        this.listEl.innerHTML = '';
        this.selected.forEach((item, id) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between border rounded px-3 py-2 mb-1';
            row.innerHTML = `
                <span>${studentLabel(item)}</span>
                <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                    aria-label="นำนักเรียนออก">
                    <i class="bi bi-x" aria-hidden="true"></i>
                </button>
                <input type="hidden" name="student_enrollment_ids[]" value="${id}">
            `;
            row.querySelector('button').addEventListener('click', () => this.toggle(item));
            this.listEl.appendChild(row);
        });

        if (this.emptyEl) {
            this.emptyEl.classList.toggle('d-none', this.selected.size > 0);
        }
    }
}
class PersonnelPicker {
    constructor(root) {
        this.searchUrl = root.dataset.searchPersonnelUrl;
        this.selected = new Map((JSON.parse(root.dataset.initialPersonnel || '[]')).map((p) => [p.id, p]));
        this.page = 1;

        this.searchInput = document.getElementById('personnelPickerSearch');
        this.clearSearchButton = document.getElementById('personnelPickerClearSearch');
        this.resultsEl = document.getElementById('personnelPickerResults');
        this.paginationEl = document.getElementById('personnelPickerPagination');
        this.listEl = document.getElementById('selectedPersonnelList');
        this.emptyEl = document.getElementById('selectedPersonnelEmpty');
        this.controller = null;

        bindPickerSearch(this.searchInput, this.clearSearchButton, () => this.search(1));
        document.getElementById('personnelPickerModal')?.addEventListener('show.bs.modal', () => this.search(1));

        this.renderSelected();
    }

    async search(page) {
        if (!this.searchUrl || !this.resultsEl) {
            return;
        }

        this.controller?.abort();
        const request = new AbortController();
        this.controller = request;
        this.page = page;
        const params = new URLSearchParams({
            q: this.searchInput?.value || '',
            page: String(page),
        });

        setPickerLoading(this.resultsEl, true);

        try {
            const response = await fetch(`${this.searchUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            this.renderResults(data);
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.resultsEl.innerHTML = '<div class="text-danger small p-2">เกิดข้อผิดพลาดในการค้นหา</div>';
                renderPagination(this.paginationEl, null, () => {});
            }
        } finally {
            if (this.controller === request) {
                this.controller = null;
                setPickerLoading(this.resultsEl, false);
            }
        }
    }
    renderResults(data) {
        this.resultsEl.innerHTML = '';

        if (!data.data || data.data.length === 0) {
            this.resultsEl.innerHTML = '<div class="text-muted small p-2">ไม่พบข้อมูล</div>';
        }

        (data.data || []).forEach((item) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3';

            const identity = document.createElement('span');
            identity.className = 'd-flex flex-column align-items-start text-start flex-grow-1 overflow-hidden';

            const label = document.createElement('span');
            label.className = 'text-truncate w-100';
            label.textContent = personnelLabel(item);
            identity.appendChild(label);

            if (item.organizational_unit_name) {
                const unit = document.createElement('small');
                unit.className = 'text-muted text-truncate w-100';
                unit.textContent = item.organizational_unit_name;
                identity.appendChild(unit);
            }

            row.appendChild(identity);

            const isSelected = this.selected.has(item.id);
            const badge = document.createElement('span');
            badge.className = `badge flex-shrink-0 ${isSelected ? 'text-bg-success' : 'text-bg-light border'}`;
            badge.textContent = isSelected ? 'เลือกแล้ว' : 'เลือก';
            row.appendChild(badge);

            row.addEventListener('click', () => this.toggle(item));
            this.resultsEl.appendChild(row);
        });

        renderPagination(this.paginationEl, data, (page) => this.search(page));
    }

    toggle(item) {
        if (this.selected.has(item.id)) {
            this.selected.delete(item.id);
        } else {
            this.selected.set(item.id, { ...item, duty_role: item.duty_role || '' });
        }
        this.renderSelected();
        this.search(this.page);
    }
    renderSelected() {
        if (!this.listEl) {
            return;
        }

        this.listEl.innerHTML = '';
        let index = 0;
        this.selected.forEach((item, id) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-2 border rounded px-3 py-2 mb-1';

            const label = document.createElement('span');
            label.className = 'flex-shrink-0';
            label.textContent = personnelLabel(item);

            const dutyRole = document.createElement('input');
            dutyRole.type = 'text';
            dutyRole.className = 'form-control form-control-sm';
            dutyRole.placeholder = 'บทบาท เช่น ครูผู้ฝึกสอน';
            dutyRole.name = `personnel[${index}][duty_role]`;
            dutyRole.value = item.duty_role || '';
            dutyRole.addEventListener('input', (e) => {
                item.duty_role = e.target.value;
            });

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'btn btn-sm btn-outline-danger flex-shrink-0';
            removeButton.setAttribute('aria-label', 'นำบุคลากรออก');

            const removeIcon = document.createElement('i');
            removeIcon.className = 'bi bi-x';
            removeIcon.setAttribute('aria-hidden', 'true');
            removeButton.appendChild(removeIcon);
            removeButton.addEventListener('click', () => this.toggle(item));

            const personnelId = document.createElement('input');
            personnelId.type = 'hidden';
            personnelId.name = `personnel[${index}][personnel_id]`;
            personnelId.value = String(id);

            row.append(label, dutyRole, removeButton, personnelId);
            this.listEl.appendChild(row);
            index += 1;
        });

        if (this.emptyEl) {
            this.emptyEl.classList.toggle('d-none', this.selected.size > 0);
        }
    }
}
function initAwardsPickers() {
    const studentRoot = document.getElementById('studentAwardPickerData');
    const schoolRoot = document.getElementById('schoolAwardPickerData');
    const personnelRoot = studentRoot || schoolRoot;

    if (studentRoot) {
        new StudentPicker(studentRoot);
    }

    if (personnelRoot) {
        new PersonnelPicker(personnelRoot);
    }
}

export function initAwardLevelOtherToggle() {
    if (!document.getElementById('studentAwardForm')) return;

    const select = document.getElementById('awardLevelSelect');
    const wrap = document.getElementById('awardLevelOtherWrap');

    if (!select || !wrap) return;

    const sync = () => {
        wrap.style.display = select.value === 'other' ? '' : 'none';
    };

    select.addEventListener('change', sync);
    sync();
}

document.addEventListener('DOMContentLoaded', initAwardsPickers);
document.addEventListener('DOMContentLoaded', initAwardLevelOtherToggle);

/**
 * FormFileQueue — จัดการคิวไฟล์ฝั่ง client สำหรับฟอร์มบันทึกรางวัล
 * ผูกกับ <input type="file"> ที่มี data-queue, data-max, และ data-type
 * แสดง preview ภาพหรือชื่อไฟล์ และให้ลบออกจากคิวได้ก่อน submit
 */
class FormFileQueue {
    constructor(input) {
        this.input   = input;
        this.queueId = input.dataset.queue;
        const parsedMax = Number.parseInt(input.dataset.max, 10);
        this.max     = Number.isNaN(parsedMax) ? 10 : Math.max(0, parsedMax);
        this.type    = input.dataset.type || 'image'; // 'image' | 'doc' | 'video'
        this.queueEl = document.getElementById(this.queueId);
        this.files   = []; // Array of { id, file, previewUrl? }
        this.nextId  = 0;

        if (!this.queueEl) return;
        this.input.formFileQueue = this;
        input.addEventListener('change', () => this.onInputChange());
    }

    onInputChange() {
        const chosen = Array.from(this.input.files);
        const canAdd = this.max - this.files.length;
        const toAdd  = chosen.slice(0, canAdd);

        toAdd.forEach(file => {
            const entry = { id: this.nextId++, file };
            if (this.type === 'image') {
                entry.previewUrl = URL.createObjectURL(file);
            }
            this.files.push(entry);
        });

        this.input.value = '';
        this.syncToInput();
        this.render();
        this.emitChange();
    }

    remove(id) {
        const idx = this.files.findIndex(f => f.id === id);
        if (idx === -1) return;
        if (this.files[idx].previewUrl) URL.revokeObjectURL(this.files[idx].previewUrl);
        this.files.splice(idx, 1);
        this.syncToInput();
        this.render();
        this.emitChange();
    }

    syncToInput() {
        const dt = new DataTransfer();
        this.files.forEach(entry => dt.items.add(entry.file));
        this.input.files = dt.files;
    }

    setMax(max) {
        this.max = Math.max(0, Number.parseInt(max, 10) || 0);
        this.input.dataset.max = String(this.max);
    }

    getCount() {
        return this.files.length;
    }

    emitChange() {
        this.input.dispatchEvent(new CustomEvent('form-file-queue:changed', { bubbles: true }));
    }

    render() {
        this.queueEl.innerHTML = '';
        if (this.files.length === 0) return;

        if (this.type === 'image') {
            this.renderImages();
        } else {
            this.renderFileList();
        }
    }

    renderImages() {
        const row = document.createElement('div');
        row.className = 'row g-2';
        const containedPreview = this.input.dataset.previewFit === 'contain';

        this.files.forEach(entry => {
            const col = document.createElement('div');
            if (containedPreview) {
                col.className = 'col-6 col-sm-4 col-lg-3';
                col.innerHTML = `
                    <div class="school-award-queued-image">
                        <img>
                        <button type="button" class="btn btn-sm btn-danger" aria-label="นำภาพออกจากคิว">
                            <i class="bi bi-x" aria-hidden="true"></i>
                        </button>
                        <div class="school-award-queued-file-name text-truncate" data-file-name></div>
                    </div>
                `;
            } else {
                col.className = 'col-6 col-sm-4 col-md-3 col-lg-2';
                col.innerHTML = `
                    <div class="position-relative border rounded overflow-hidden" style="aspect-ratio:1">
                        <img class="w-100 h-100 object-fit-cover">
                        <button type="button"
                            class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 p-0 lh-1"
                            style="width:1.5rem;height:1.5rem" aria-label="ลบ">
                            <i class="bi bi-x"></i>
                        </button>
                        <div class="position-absolute bottom-0 start-0 end-0 bg-white bg-opacity-75
                                    text-center small text-truncate px-1" data-file-name></div>
                    </div>
                `;
            }

            const image = col.querySelector('img');
            image.src = entry.previewUrl;
            image.alt = entry.file.name;

            const fileName = col.querySelector('[data-file-name]');
            fileName.title = entry.file.name;
            fileName.textContent = entry.file.name;

            col.querySelector('button').addEventListener('click', () => this.remove(entry.id));
            row.appendChild(col);
        });

        this.queueEl.appendChild(row);
    }

    renderFileList() {
        const ul = document.createElement('ul');
        ul.className = 'list-group';

        this.files.forEach(entry => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex align-items-center justify-content-between gap-2';
            const sizeMb = (entry.file.size / 1024 / 1024).toFixed(2);
            li.innerHTML = `
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi text-secondary flex-shrink-0" data-file-icon></i>
                    <span class="text-truncate" data-file-name></span>
                    <span class="text-muted small flex-shrink-0" data-file-size></span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" aria-label="ลบ">
                    <i class="bi bi-x"></i>
                </button>
            `;

            li.querySelector('[data-file-icon]').classList.add(this.type === 'video' ? 'bi-film' : 'bi-file-earmark-text');
            li.querySelector('[data-file-name]').textContent = entry.file.name;
            li.querySelector('[data-file-size]').textContent = `${sizeMb} MB`;

            li.querySelector('button').addEventListener('click', () => this.remove(entry.id));
            ul.appendChild(li);
        });

        this.queueEl.appendChild(ul);
    }
}

function initFormFileQueues() {
    document.querySelectorAll('input[type="file"][data-queue]').forEach(input => {
        new FormFileQueue(input);
    });
}

function initSubmitLoadingForms() {
    document.querySelectorAll('form[data-submit-loading]').forEach(form => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-submit-button]');
            if (!button) return;

            button.disabled = true;
            form.querySelector('[data-submit-label]')?.classList.add('d-none');
            form.querySelector('[data-submit-spinner]')?.classList.remove('d-none');
        });
    });
}

function initSchoolAwardImagePreview() {
    const modal = document.getElementById('schoolAwardImagePreviewModal');
    if (!modal) return;

    const image = modal.querySelector('[data-award-image-modal-image]');
    const title = modal.querySelector('#schoolAwardImagePreviewTitle');
    const download = modal.querySelector('[data-award-image-download]');

    modal.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget?.closest('[data-award-image-preview]');
        if (!trigger || !image) return;

        const source = trigger.dataset.awardImageSrc || '';
        const imageTitle = trigger.dataset.awardImageTitle || 'ภาพหลักฐาน';
        image.src = source;
        image.alt = imageTitle;
        if (title) title.textContent = imageTitle;
        if (download) download.href = source;
    });

    modal.addEventListener('hidden.bs.modal', () => {
        if (!image) return;
        image.src = '';
        image.alt = '';
    });
}

function initSchoolAwardAttachmentRemoval() {
    const root = document.querySelector('[data-school-award-attachments]');
    if (!root) return;

    const syncRemovalItem = (item, input) => {
        const toggle = item.querySelector('[data-attachment-removal-toggle]');
        const icon = toggle?.querySelector('[data-removal-icon]');
        const label = toggle?.querySelector('[data-removal-label]');
        const isMediaButton = toggle?.classList.contains('school-award-remove-media');

        item.classList.toggle('is-pending-removal', input.checked);
        toggle?.classList.toggle('btn-outline-danger', !input.checked);
        toggle?.classList.toggle('btn-outline-secondary', input.checked);
        toggle?.setAttribute('aria-pressed', input.checked ? 'true' : 'false');

        if (icon) {
            icon.classList.toggle('bi-trash', !input.checked);
            icon.classList.toggle('bi-arrow-counterclockwise', input.checked);
        }
        if (label) {
            label.textContent = input.checked
                ? (isMediaButton ? 'ยกเลิกการนำภาพออก' : 'ยกเลิก')
                : (isMediaButton ? 'นำภาพออก' : 'นำออก');
        }
    };

    root.querySelectorAll('[data-attachment-category]').forEach(group => {
        const maximum = Number.parseInt(group.dataset.attachmentMax, 10) || 0;
        const existingCount = Number.parseInt(group.dataset.existingCount, 10) || 0;
        const fileInput = group.querySelector('input[type="file"][data-queue]');
        const picker = group.querySelector('[data-attachment-picker]');
        const count = group.querySelector('[data-attachment-count]');
        const capacityError = group.querySelector('[data-attachment-capacity-error]');

        const pendingCount = () => group.querySelectorAll('[data-attachment-removal-input]:checked').length;
        const queueCount = () => fileInput?.formFileQueue?.getCount() || 0;
        const capacity = () => Math.max(0, maximum - existingCount + pendingCount());

        const syncGroup = () => {
            const availableCapacity = capacity();
            const canChoose = queueCount() < availableCapacity;

            fileInput?.formFileQueue?.setMax(availableCapacity);
            if (fileInput) fileInput.disabled = availableCapacity === 0 && queueCount() === 0;
            picker?.classList.toggle('disabled', !canChoose);
            picker?.setAttribute('aria-disabled', canChoose ? 'false' : 'true');
            if (count) count.textContent = `${existingCount - pendingCount() + queueCount()} / ${maximum}`;
        };

        group.querySelectorAll('[data-attachment-removal-item]').forEach(item => {
            const input = item.querySelector('[data-attachment-removal-input]');
            const toggle = item.querySelector('[data-attachment-removal-toggle]');
            if (!input || !toggle) return;

            syncRemovalItem(item, input);
            toggle.addEventListener('click', () => {
                if (input.checked && queueCount() > capacity() - 1) {
                    capacityError?.classList.remove('d-none');
                    return;
                }

                input.checked = !input.checked;
                capacityError?.classList.add('d-none');
                syncRemovalItem(item, input);
                syncGroup();
            });
        });

        fileInput?.addEventListener('form-file-queue:changed', () => {
            capacityError?.classList.add('d-none');
            syncGroup();
        });
        syncGroup();
    });
}

/**
 * AwardSearch — auto-search พร้อม debounce, AbortController และ History API
 * ค่าเริ่มต้นยังรองรับหน้ารางวัลนักเรียน ส่วนหน้าอื่นกำหนด element IDs ผ่าน data attributes
 */
export class StudentAwardSearch {
    constructor(root) {
        this.searchUrl  = root.dataset.searchUrl;
        this.form       = document.getElementById(root.dataset.formId || 'studentAwardFilterForm');
        this.container  = document.getElementById(root.dataset.resultsId || 'awardsTableContainer');
        this.statusEl   = document.getElementById(root.dataset.statusId || 'searchStatusMessage');
        this.queryInput = document.getElementById(root.dataset.queryId || 'filterQuery');
        this.clearBtn   = document.getElementById(root.dataset.clearId || 'clearQueryBtn');
        this.controller = null;
        this.fieldMap   = this._parseFieldMap(root.dataset.fieldMap) || {
            q:                      'filterQuery',
            academic_year_id:       'filterAcademicYear',
            organizational_unit_id: 'filterOrgUnit',
            award_level:             'filterAwardLevel',
            per_page:                'filterPerPage',
        };
        this.changeFields = (root.dataset.changeFields
            || 'filterAcademicYear,filterOrgUnit,filterAwardLevel,filterPerPage')
            .split(',')
            .map(id => id.trim())
            .filter(Boolean);

        if (!this.form || !this.container) return;

        this.defaultValues = Object.fromEntries(
            Object.entries(this.fieldMap).map(([param, id]) => [
                param,
                document.getElementById(id)?.value ?? '',
            ]),
        );

        this._bindEvents();
        this._syncClearBtn();
    }

    _parseFieldMap(value) {
        if (!value) return null;

        try {
            const parsed = JSON.parse(value);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch {
            return null;
        }
    }

    _bindEvents() {
        const debouncedSearch = debounce(() => this.search(1, { historyMode: 'replace' }), 320);

        this.queryInput?.addEventListener('input', (event) => {
            this._syncClearBtn();
            this.controller?.abort();
            if (!event?.isComposing) debouncedSearch();
        });
        this.queryInput?.addEventListener('compositionend', () => {
            this._syncClearBtn();
            debouncedSearch();
        });

        this.form.addEventListener('submit', event => {
            event.preventDefault();
            this.search(1, { historyMode: 'replace' });
        });

        // ปุ่มล้างคำค้น
        this.clearBtn?.addEventListener('click', () => {
            if (this.queryInput) this.queryInput.value = '';
            this._syncClearBtn();
            this.search(1, { historyMode: 'replace' });
        });

        // Dropdown — ค้นหาทันที
        this.changeFields.forEach(id => {
            document.getElementById(id)?.addEventListener('change', () => {
                this.search(1, { historyMode: 'replace' });
            });
        });

        // Intercept pagination clicks (event delegation)
        this.container.addEventListener('click', e => {
            const link = e.target.closest('.pagination a[href]');
            if (!link) return;
            e.preventDefault();
            const url = new URL(link.href, window.location.href);
            const page = parseInt(url.searchParams.get('page') || '1', 10);
            this.search(page, { historyMode: 'push', scrollToResults: true });
        });

        // ปุ่ม ล้างตัวกรอง — ปล่อยให้ navigate ปกติ (ไม่ intercept)

        // Browser back/forward
        window.addEventListener('popstate', () => this._loadFromUrl());
    }

    _syncClearBtn() {
        if (!this.clearBtn || !this.queryInput) return;
        const hasValue = this.queryInput.value.length > 0;
        this.clearBtn.classList.toggle('d-none', !hasValue);
    }

    _setStatus(message, isError = false) {
        if (!this.statusEl) return;

        this.statusEl.textContent = message;
        this.statusEl.classList.toggle('d-none', message === '');
        this.statusEl.classList.toggle('text-danger', isError);
        this.statusEl.classList.toggle('text-muted', !isError);
        this.container?.setAttribute?.('aria-busy', message !== '' && !isError ? 'true' : 'false');
    }

    _buildParams(page) {
        const fd     = new FormData(this.form);
        const params = new URLSearchParams();
        for (const [key, val] of fd.entries()) {
            if (val !== '') params.set(key, val);
        }
        if (page > 1) {
            params.set('page', String(page));
        } else {
            params.delete('page');
        }
        return params;
    }

    _buildUrl(params) {
        const url = new URL(this.searchUrl, window.location.href);
        url.search = params.toString();

        return `${url.pathname}${url.search}`;
    }

    async search(page = 1, { historyMode = 'replace', scrollToResults = false } = {}) {
        // ยกเลิก request ก่อนหน้า
        if (this.controller) this.controller.abort();
        this.controller = new AbortController();

        const params = this._buildParams(page);
        const newUrl = this._buildUrl(params);

        this._setStatus('กำลังค้นหา...');

        try {
            const res = await fetch(newUrl, {
                headers: {
                    'Accept':           'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: this.controller.signal,
            });

            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            this.container.innerHTML = data.html;

            const currentUrl = `${window.location.pathname}${window.location.search}`;
            if (newUrl !== currentUrl) {
                if (historyMode === 'push') {
                    window.history.pushState({ page }, '', newUrl);
                } else if (historyMode === 'replace') {
                    window.history.replaceState({ page }, '', newUrl);
                }
            }

            this._setStatus('');

            if (scrollToResults) {
                this.container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            this._setStatus('เกิดข้อผิดพลาดในการค้นหา กรุณาลองใหม่อีกครั้ง', true);
        }
    }

    _loadFromUrl() {
        const params = new URLSearchParams(window.location.search);

        // อัปเดตค่า form fields ให้ตรงกับ URL
        Object.entries(this.fieldMap).forEach(([param, id]) => {
            const el = document.getElementById(id);
            if (!el) return;

            const value = params.has(param) ? params.get(param) : this.defaultValues[param];
            const hasOption = !el.options || Array.from(el.options).some(option => option.value === value);
            el.value = hasOption ? value : this.defaultValues[param];
        });
        this._syncClearBtn();

        const requestedPage = parseInt(params.get('page') || '1', 10);
        const page = Number.isInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;
        this.search(page, { historyMode: 'none' });
    }
}

function initStudentAwardSearch() {
    ['studentAwardSearchRoot', 'schoolAwardSearchRoot'].forEach(id => {
        const root = document.getElementById(id);
        if (root) new StudentAwardSearch(root);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initFormFileQueues();
    initSubmitLoadingForms();
    initSchoolAwardImagePreview();
    initSchoolAwardAttachmentRemoval();
    initStudentAwardSearch();
});
