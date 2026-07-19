function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function classGroupOptionLabel(item) {
    return `${item.display_name} (${item.class_code})`;
}

class ClassGroupPicker {
    constructor(root) {
        this.root = root;
        this.listUrl = root.dataset.listUrl;
        this.createUrl = root.dataset.createUrl;
        this.yearInput = document.querySelector(root.dataset.academicYearSelect);
        this.select = root.querySelector('[data-class-group-select]');
        this.modalEl = document.querySelector(root.dataset.modalTarget);
        this.submitButton = this.modalEl?.querySelector('[data-create-submit]');
        this.errorEl = this.modalEl?.querySelector('[data-create-error]');
        this.gradeLevelEl = this.modalEl?.querySelector('[data-new-grade-level]');
        this.roomNumberEl = this.modalEl?.querySelector('[data-new-room-number]');

        this.yearInput?.addEventListener('change', () => this.reload());

        this.submitButton?.addEventListener('click', (event) => {
            event.preventDefault();
            this.createClassGroup();
        });

        this.modalEl?.addEventListener('show.bs.modal', () => this.clearError());
    }

    async reload(selectClassGroupId = null) {
        if (!this.listUrl || !this.select) {
            return;
        }

        const academicYearId = this.yearInput ? this.yearInput.value : '';
        const previousValue = this.select.value;

        if (!academicYearId) {
            this.select.innerHTML = '<option value="">-- เลือกห้องเรียน --</option>';
            return;
        }

        const params = new URLSearchParams({ academic_year_id: academicYearId });
        const response = await fetch(`${this.listUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        const desiredValue = selectClassGroupId !== null ? String(selectClassGroupId) : previousValue;

        this.select.innerHTML = '<option value="">-- เลือกห้องเรียน --</option>';
        (data.data || []).forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = classGroupOptionLabel(item);
            option.selected = option.value === desiredValue;
            this.select.appendChild(option);
        });
    }

    async createClassGroup() {
        const academicYearId = this.yearInput ? this.yearInput.value : '';

        if (!academicYearId) {
            this.showError('กรุณาเลือกปีการศึกษาก่อนสร้างห้องเรียน');
            return;
        }

        const response = await fetch(this.createUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({
                academic_year_id: academicYearId,
                grade_level: this.gradeLevelEl?.value,
                room_number: this.roomNumberEl?.value,
            }),
        });

        if (response.status === 201) {
            const data = await response.json();
            await this.reload(data.data.id);
            bootstrap.Modal.getOrCreateInstance(this.modalEl).hide();
            this.resetFields();
            return;
        }

        if (response.status === 422) {
            const data = await response.json();
            const firstError = Object.values(data.errors || {})[0]?.[0];
            this.showError(firstError || 'ข้อมูลไม่ถูกต้อง');
            return;
        }

        if (response.status === 403) {
            const data = await response.json().catch(() => null);
            this.showError(data?.message || 'ไม่มีสิทธิ์ หรือไม่สามารถสร้างห้องเรียนในปีการศึกษานี้ได้ในขณะนี้');
            return;
        }

        this.showError('เกิดข้อผิดพลาด ไม่สามารถสร้างห้องเรียนได้');
    }

    showError(message) {
        if (!this.errorEl) {
            return;
        }
        this.errorEl.textContent = message;
        this.errorEl.classList.remove('d-none');
    }

    clearError() {
        if (!this.errorEl) {
            return;
        }
        this.errorEl.textContent = '';
        this.errorEl.classList.add('d-none');
    }

    resetFields() {
        if (this.gradeLevelEl) {
            this.gradeLevelEl.selectedIndex = 0;
        }
        if (this.roomNumberEl) {
            this.roomNumberEl.value = '';
        }
    }
}

export function initClassGroupPickers() {
    document.querySelectorAll('[data-class-group-picker]').forEach((root) => {
        new ClassGroupPicker(root);
    });
}

document.addEventListener('DOMContentLoaded', initClassGroupPickers);
