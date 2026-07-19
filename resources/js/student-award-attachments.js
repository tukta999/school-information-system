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
        uploadBtn.disabled = true;
        statusEl.textContent = '';
        let uploaded = 0;
        let failed   = 0;

        for (const item of [...queue]) {
            const progressEl = queueEl.querySelector(`.upload-progress-${item.id}`);
            if (progressEl) progressEl.textContent = 'กำลังอัปโหลด...';

            const form = new FormData();
            form.append('_token', csrf);
            form.append('category', 'image');
            form.append('file', item.file, item.file.name);

            try {
                const resp = await fetch(storeUrl, { method: 'POST', body: form });
                if (resp.ok || resp.redirected) {
                    URL.revokeObjectURL(item.previewUrl);
                    queue = queue.filter(q => q.id !== item.id);
                    uploaded++;
                    if (progressEl) progressEl.textContent = 'สำเร็จ';
                } else {
                    failed++;
                    if (progressEl) progressEl.textContent = 'ล้มเหลว';
                }
            } catch {
                failed++;
                if (progressEl) progressEl.textContent = 'ล้มเหลว';
            }
        }

        uploadBtn.disabled = false;
        renderQueue();

        if (failed === 0 && uploaded > 0) {
            // reload page to show saved photos
            window.location.reload();
        } else if (failed > 0) {
            statusEl.textContent = `อัปโหลดสำเร็จ ${uploaded} ภาพ ล้มเหลว ${failed} ภาพ`;
        }
    });
}

document.addEventListener('DOMContentLoaded', initStudentPhotoUpload);
