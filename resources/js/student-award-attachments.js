function initStudentPhotoUpload() {
    const root = document.getElementById('studentPhotoUpload');
    if (!root) return;

    const storeUrl   = root.dataset.storeUrl;
    const csrf       = root.dataset.csrf;
    const remaining  = parseInt(root.dataset.remaining, 10);
    const input      = document.getElementById('photoFileInput');
    const queueEl    = document.getElementById('photoPreviewQueue');
    const uploadBtn  = document.getElementById('photoUploadBtn');
    const statusEl   = document.getElementById('photoUploadStatus');
    const reasonRequired = root.dataset.reasonRequired === 'true';
    const reasonInput = root.dataset.reasonInput
        ? document.getElementById(root.dataset.reasonInput)
        : null;

    // queue: array of { file, previewUrl, id }
    let queue = [];
    let nextId = 0;

    input.addEventListener('change', () => {
        const files = Array.from(input.files);
        const canAdd = remaining - queue.length;
        const toAdd  = files.slice(0, canAdd);

        if (files.length > canAdd) {
            statusEl.textContent = `เลือกได้อีกเพียง ${canAdd} ภาพ (ข้ามไฟล์ที่เกินแล้ว)`;
        } else {
            statusEl.textContent = '';
        }

        toAdd.forEach(file => {
            const id = nextId++;
            const url = URL.createObjectURL(file);
            queue.push({ file, previewUrl: url, id });
        });

        // reset input so same file can be re-selected
        input.value = '';
        renderQueue();
    });

    function renderQueue() {
        queueEl.innerHTML = '';
        queue.forEach(item => {
            const col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-3 col-lg-2';
            col.innerHTML = `
                <div class="position-relative border rounded overflow-hidden" style="aspect-ratio:1" data-queue-id="${item.id}">
                    <img src="${item.previewUrl}" class="w-100 h-100 object-fit-cover" alt="preview">
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 p-0 lh-1 remove-from-queue"
                        style="width:1.5rem;height:1.5rem" data-id="${item.id}">
                        <i class="bi bi-x"></i>
                    </button>
                    <div class="position-absolute bottom-0 start-0 end-0 bg-white bg-opacity-75 text-center small upload-progress-${item.id}"></div>
                </div>
            `;
            queueEl.appendChild(col);
        });

        queueEl.querySelectorAll('.remove-from-queue').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = parseInt(btn.dataset.id, 10);
                const idx = queue.findIndex(q => q.id === id);
                if (idx !== -1) {
                    URL.revokeObjectURL(queue[idx].previewUrl);
                    queue.splice(idx, 1);
                }
                renderQueue();
                updateUploadBtn();
            });
        });

        updateUploadBtn();
    }

    function updateUploadBtn() {
        if (queue.length > 0) {
            uploadBtn.classList.remove('d-none');
            uploadBtn.textContent = `อัปโหลด ${queue.length} ภาพ`;
        } else {
            uploadBtn.classList.add('d-none');
        }
    }

    uploadBtn.addEventListener('click', async () => {
        const reason = reasonInput?.value.trim() || '';

        if (reasonRequired && reason === '') {
            reasonInput?.classList.add('is-invalid');
            reasonInput?.focus();
            statusEl.textContent = 'กรุณาระบุเหตุผลในการเพิ่มภาพของปีการศึกษาที่ปิดแล้ว';
            return;
        }

        reasonInput?.classList.remove('is-invalid');
        uploadBtn.disabled = true;
        statusEl.textContent = '';
        let uploaded = 0;
        let failed   = 0;
        let firstError = '';

        for (const item of [...queue]) {
            const progressEl = queueEl.querySelector(`.upload-progress-${item.id}`);
            if (progressEl) progressEl.textContent = 'กำลังอัปโหลด...';

            const form = new FormData();
            form.append('_token', csrf);
            form.append('category', 'image');
            form.append('file', item.file, item.file.name);
            if (reason !== '') form.append('reason', reason);

            try {
                const resp = await fetch(storeUrl, {
                    method: 'POST',
                    body: form,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (resp.ok && !resp.redirected) {
                    URL.revokeObjectURL(item.previewUrl);
                    queue = queue.filter(q => q.id !== item.id);
                    uploaded++;
                    if (progressEl) progressEl.textContent = 'สำเร็จ';
                } else {
                    failed++;
                    firstError ||= await getUploadErrorMessage(resp);
                    if (progressEl) progressEl.textContent = 'ล้มเหลว';
                }
            } catch {
                failed++;
                firstError ||= 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ กรุณาลองใหม่';
                if (progressEl) progressEl.textContent = 'ล้มเหลว';
            }
        }

        uploadBtn.disabled = false;
        renderQueue();

        if (failed === 0 && uploaded > 0) {
            // reload page to show saved photos
            window.location.reload();
        } else if (failed > 0) {
            const summary = `อัปโหลดสำเร็จ ${uploaded} ภาพ ล้มเหลว ${failed} ภาพ`;
            statusEl.textContent = firstError ? `${firstError} (${summary})` : summary;
        }
    });
}

async function getUploadErrorMessage(response) {
    if (response.redirected) {
        return 'เซสชันหมดอายุหรือไม่มีสิทธิ์ กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง';
    }

    if (response.status === 413) {
        return 'ไฟล์มีขนาดใหญ่เกินกว่าที่เซิร์ฟเวอร์รองรับ';
    }

    const contentType = response.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
        try {
            const payload = await response.json();
            const validationMessages = Object.values(payload.errors || {}).flat();

            return validationMessages[0] || payload.message || 'ไม่สามารถอัปโหลดไฟล์ได้';
        } catch {
            return 'ไม่สามารถอ่านผลการอัปโหลดจากเซิร์ฟเวอร์ได้';
        }
    }

    return 'ไม่สามารถอัปโหลดไฟล์ได้ กรุณาตรวจสอบไฟล์และลองอีกครั้ง';
}

function initStudentAwardClosedYearReason() {
    const yearSelect = document.getElementById('academicYearSelect');
    const reasonWrap = document.getElementById('closedYearAttachmentReason');

    if (!yearSelect || !reasonWrap) return;

    const syncReasonVisibility = () => {
        const selectedOption = yearSelect.options[yearSelect.selectedIndex];
        reasonWrap.classList.toggle('d-none', selectedOption?.dataset.isClosed !== 'true');
    };

    yearSelect.addEventListener('change', syncReasonVisibility);
    syncReasonVisibility();
}

document.addEventListener('DOMContentLoaded', () => {
    initStudentPhotoUpload();
    initStudentAwardClosedYearReason();
});
