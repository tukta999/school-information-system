function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

function renderPagination(container, meta, onPageClick) {
    container.innerHTML = '';
    if (!meta || meta.last_page <= 1) {
        return;
    }

    for (let page = 1; page <= meta.last_page; page += 1) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `btn btn-sm ${page === meta.current_page ? 'btn-primary' : 'btn-outline-secondary'}`;
        btn.textContent = String(page);
        btn.addEventListener('click', () => onPageClick(page));
        container.appendChild(btn);
    }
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
        this.resultsEl = document.getElementById('studentPickerResults');
        this.paginationEl = document.getElementById('studentPickerPagination');
        this.listEl = document.getElementById('selectedStudentsList');
        this.emptyEl = document.getElementById('selectedStudentsEmpty');

        this.searchInput?.addEventListener('input', debounce(() => this.search(1), 300));
        document.getElementById('studentPickerModal')?.addEventListener('show.bs.modal', () => this.search(1));

        this.renderSelected();
    }
    async search(page) {
        if (!this.searchUrl || !this.resultsEl) {
            return;
        }

        const academicYearId = this.yearSelect ? this.yearSelect.value : '';
        if (!academicYearId) {
            this.resultsEl.innerHTML = '<div class="text-muted small p-2">กรุณาเลือกปีการศึกษาก่อนค้นหา</div>';
            return;
        }

        this.page = page;
        const params = new URLSearchParams({
            academic_year_id: academicYearId,
            q: this.searchInput?.value || '',
            page: String(page),
        });

        const response = await fetch(`${this.searchUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            this.resultsEl.innerHTML = '<div class="text-danger small p-2">เกิดข้อผิดพลาดในการค้นหา</div>';
            return;
        }

        const data = await response.json();
        this.renderResults(data);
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
            row.innerHTML = `<span>${studentLabel(item)}</span>`;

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
                <button type="button" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-x"></i>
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
        this.resultsEl = document.getElementById('personnelPickerResults');
        this.paginationEl = document.getElementById('personnelPickerPagination');
        this.listEl = document.getElementById('selectedPersonnelList');
        this.emptyEl = document.getElementById('selectedPersonnelEmpty');

        this.searchInput?.addEventListener('input', debounce(() => this.search(1), 300));
        document.getElementById('personnelPickerModal')?.addEventListener('show.bs.modal', () => this.search(1));

        this.renderSelected();
    }

    async search(page) {
        if (!this.searchUrl || !this.resultsEl) {
            return;
        }

        this.page = page;
        const params = new URLSearchParams({
            q: this.searchInput?.value || '',
            page: String(page),
        });

        const response = await fetch(`${this.searchUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            this.resultsEl.innerHTML = '<div class="text-danger small p-2">เกิดข้อผิดพลาดในการค้นหา</div>';
            return;
        }

        const data = await response.json();
        this.renderResults(data);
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
            row.innerHTML = `<span>${personnelLabel(item)}</span>`;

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
            row.innerHTML = `
                <span class="flex-shrink-0">${personnelLabel(item)}</span>
                <input type="text" class="form-control form-control-sm" placeholder="บทบาท เช่น ครูผู้ฝึกสอน"
                    name="personnel[${index}][duty_role]" value="${item.duty_role || ''}">
                <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0">
                    <i class="bi bi-x"></i>
                </button>
                <input type="hidden" name="personnel[${index}][personnel_id]" value="${id}">
            `;
            row.querySelector('input[type=text]').addEventListener('input', (e) => {
                item.duty_role = e.target.value;
            });
            row.querySelector('button').addEventListener('click', () => this.toggle(item));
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

document.addEventListener('DOMContentLoaded', initAwardsPickers);

