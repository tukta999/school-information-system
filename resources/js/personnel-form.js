import { Modal } from 'bootstrap';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

const BE_YEAR_OFFSET = 543;
const DAY_IN_MILLISECONDS = 86_400_000;
const PROFILE_PHOTO_WIDTH = 800;
const PROFILE_PHOTO_HEIGHT = 1000;

function parseIsoDate(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');

    if (!match) return null;

    const [, year, month, day] = match;
    const date = new Date(Date.UTC(Number(year), Number(month) - 1, Number(day)));

    if (
        date.getUTCFullYear() !== Number(year)
        || date.getUTCMonth() !== Number(month) - 1
        || date.getUTCDate() !== Number(day)
    ) {
        return null;
    }

    return date;
}

function daysInMonth(year, month) {
    return new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
}

function addYearsClamped(date, years) {
    const year = date.getUTCFullYear() + years;
    const month = date.getUTCMonth();
    const day = Math.min(date.getUTCDate(), daysInMonth(year, month));

    return new Date(Date.UTC(year, month, day));
}

function addMonthsClamped(date, months) {
    const totalMonths = (date.getUTCFullYear() * 12) + date.getUTCMonth() + months;
    const year = Math.floor(totalMonths / 12);
    const month = totalMonths % 12;
    const day = Math.min(date.getUTCDate(), daysInMonth(year, month));

    return new Date(Date.UTC(year, month, day));
}

function calendarDifference(start, end) {
    if (end < start) return null;

    let years = end.getUTCFullYear() - start.getUTCFullYear();
    let cursor = addYearsClamped(start, years);

    if (cursor > end) {
        years -= 1;
        cursor = addYearsClamped(start, years);
    }

    let months = ((end.getUTCFullYear() - cursor.getUTCFullYear()) * 12)
        + end.getUTCMonth() - cursor.getUTCMonth();
    let monthCursor = addMonthsClamped(cursor, months);

    if (monthCursor > end) {
        months -= 1;
        monthCursor = addMonthsClamped(cursor, months);
    }

    return {
        years,
        months,
        days: Math.round((end.getTime() - monthCursor.getTime()) / DAY_IN_MILLISECONDS),
    };
}

function retirementDate(birthDate) {
    if (!birthDate) return null;

    const birthdayIsAfterSeptember = birthDate.getUTCMonth() > 8
        || (birthDate.getUTCMonth() === 8 && birthDate.getUTCDate() > 30);
    const retirementYear = birthDate.getUTCFullYear() + 60 + (birthdayIsAfterSeptember ? 1 : 0);

    return new Date(Date.UTC(retirementYear, 8, 30));
}

function formatThaiDate(date) {
    if (!date) return '—';

    const day = String(date.getUTCDate()).padStart(2, '0');
    const month = String(date.getUTCMonth() + 1).padStart(2, '0');

    return `${day}/${month}/${date.getUTCFullYear() + BE_YEAR_OFFSET}`;
}

function formatDuration(duration) {
    if (!duration) return '—';

    const parts = [];

    if (duration.years) parts.push(`${duration.years} ปี`);
    if (duration.months) parts.push(`${duration.months} เดือน`);
    if (duration.days || parts.length === 0) parts.push(`${duration.days} วัน`);

    return parts.join(' ');
}

function initServiceSummary(form) {
    const birthInput = form.querySelector('#personnel-birth-date');
    const startInput = form.querySelector('#personnel-gov-start');
    const endInput = form.querySelector('#personnel-gov-end');
    const retirementOutput = form.querySelector('[data-retirement-date]');
    const durationOutput = form.querySelector('[data-service-duration]');
    const basisOutput = form.querySelector('[data-service-duration-basis]');
    const today = parseIsoDate(form.dataset.today);

    if (!birthInput || !startInput || !endInput || !retirementOutput || !durationOutput || !today) return;

    const update = () => {
        const birth = parseIsoDate(birthInput.value);
        const start = parseIsoDate(startInput.value);
        const explicitEnd = parseIsoDate(endInput.value);
        const retirement = retirementDate(birth);
        const calculationEnd = explicitEnd || (retirement && retirement < today ? retirement : today);

        retirementOutput.textContent = formatThaiDate(retirement);
        durationOutput.textContent = formatDuration(start ? calendarDifference(start, calculationEnd) : null);

        if (basisOutput) {
            basisOutput.textContent = explicitEnd
                ? 'คำนวณถึงวันที่สิ้นสุดรับราชการ'
                : retirement && retirement <= today
                    ? 'คำนวณถึงวันเกษียณ'
                    : 'คำนวณถึงวันที่ปัจจุบัน';
        }

        endInput.min = startInput.value || '';
        startInput.max = explicitEnd ? endInput.value : form.dataset.today;
    };

    [birthInput, startInput, endInput].forEach((input) => {
        input.addEventListener('input', update);
        input.addEventListener('change', update);
    });

    update();
}

function initMatchingPositionNumber(form) {
    const staffCodeInput = form.querySelector('#personnel-staff-code');
    const positionNumberInput = form.querySelector('#personnel-position-number');
    const useStaffCodeInput = form.querySelector('[data-use-staff-code-as-position-number]');

    if (!staffCodeInput || !positionNumberInput || !useStaffCodeInput) return;

    const sync = () => {
        positionNumberInput.readOnly = useStaffCodeInput.checked;
        positionNumberInput.classList.toggle('personnel-synced-field', useStaffCodeInput.checked);

        if (useStaffCodeInput.checked) {
            positionNumberInput.value = staffCodeInput.value.trim().toUpperCase();
        }
    };

    staffCodeInput.addEventListener('input', sync);
    useStaffCodeInput.addEventListener('change', sync);
    sync();
}

function replaceFileInput(fileInput, file) {
    const transfer = new DataTransfer();
    transfer.items.add(file);
    fileInput.files = transfer.files;
}

function croppedFileName(originalName) {
    const nameWithoutExtension = originalName.replace(/\.[^.]+$/, '') || 'profile-photo';
    const safeName = nameWithoutExtension.replace(/[^\p{L}\p{N}._-]+/gu, '-');

    return `${safeName}-cropped.jpg`;
}

function canvasToBlob(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
            } else {
                reject(new Error('Unable to create cropped image.'));
            }
        }, 'image/jpeg', 0.9);
    });
}

function initProfilePhotoEditor(form) {
    const editor = form.querySelector('[data-profile-photo-editor]');

    if (!editor) return;

    const fileInput = editor.querySelector('[data-profile-photo-input]');
    const removeInput = editor.querySelector('[data-remove-profile-photo]');
    const clearButton = editor.querySelector('[data-clear-profile-photo]');
    const editButton = editor.querySelector('[data-edit-profile-photo]');
    const image = editor.querySelector('[data-profile-photo-image]');
    const placeholder = editor.querySelector('[data-profile-photo-placeholder]');
    const cropModalElement = form.querySelector('[data-profile-photo-crop-modal]');
    const cropImage = cropModalElement?.querySelector('[data-profile-photo-crop-image]');
    const cropError = cropModalElement?.querySelector('[data-profile-photo-crop-error]');
    const applyCropButton = cropModalElement?.querySelector('[data-apply-profile-photo-crop]');
    const useOriginalButton = cropModalElement?.querySelector('[data-use-original-profile-photo]');
    const originalSource = image?.getAttribute('src') || '';
    const cropModal = cropModalElement ? Modal.getOrCreateInstance(cropModalElement) : null;
    let previewUrl = null;
    let sourceUrl = null;
    let originalFile = null;
    let cropper = null;

    if (!fileInput || !image || !placeholder || !cropModalElement || !cropImage || !cropModal) return;

    const render = (source) => {
        if (source) image.setAttribute('src', source);

        image.classList.toggle('d-none', !source);
        placeholder.classList.toggle('d-none', Boolean(source));
    };

    const setCropError = (message = '') => {
        if (!cropError) return;

        cropError.textContent = message;
        cropError.classList.toggle('d-none', message === '');
    };

    const setCropBusy = (busy) => {
        if (!applyCropButton) return;

        applyCropButton.disabled = busy;
        applyCropButton.querySelector('[data-crop-apply-label]')?.classList.toggle('d-none', busy);
        applyCropButton.querySelector('[data-crop-apply-spinner]')?.classList.toggle('d-none', !busy);
    };

    const revokeUrl = (url) => {
        if (url) URL.revokeObjectURL(url);
    };

    const renderFile = (file) => {
        revokeUrl(previewUrl);
        previewUrl = file ? URL.createObjectURL(file) : null;
        render(previewUrl || (removeInput?.checked ? '' : originalSource));
    };

    const showSelectedFileActions = (show) => {
        clearButton?.classList.toggle('d-none', !show);
        editButton?.classList.toggle('d-none', !show);
    };

    const destroyCropper = () => {
        cropper?.destroy();
        cropper = null;
    };

    const openCropEditor = () => {
        if (!sourceUrl || !originalFile) return;

        setCropError();
        cropImage.src = sourceUrl;
        cropModal.show();
    };

    const clearSelectedFile = () => {
        destroyCropper();
        fileInput.value = '';
        originalFile = null;
        revokeUrl(sourceUrl);
        revokeUrl(previewUrl);
        sourceUrl = null;
        previewUrl = null;
        showSelectedFileActions(false);
        render(removeInput?.checked ? '' : originalSource);
    };

    fileInput.addEventListener('change', () => {
        const [file] = fileInput.files;

        if (!file) {
            clearSelectedFile();
            return;
        }

        originalFile = file;
        revokeUrl(sourceUrl);
        sourceUrl = URL.createObjectURL(file);
        if (removeInput) removeInput.checked = false;
        showSelectedFileActions(true);
        renderFile(file);

        if (file.type.startsWith('image/')) openCropEditor();
    });

    cropModalElement.addEventListener('shown.bs.modal', () => {
        destroyCropper();
        cropper = new Cropper(cropImage, {
            aspectRatio: 4 / 5,
            autoCropArea: 0.9,
            background: false,
            checkOrientation: true,
            dragMode: 'move',
            guides: true,
            responsive: true,
            restore: false,
            viewMode: 1,
        });
    });

    cropModalElement.addEventListener('hidden.bs.modal', () => {
        destroyCropper();
        setCropBusy(false);
        setCropError();
    });

    cropModalElement.querySelectorAll('[data-crop-action]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!cropper) return;

            const actions = {
                'zoom-in': () => cropper.zoom(0.1),
                'zoom-out': () => cropper.zoom(-0.1),
                'rotate-left': () => cropper.rotate(-90),
                'rotate-right': () => cropper.rotate(90),
                reset: () => cropper.reset(),
            };

            actions[button.dataset.cropAction]?.();
        });
    });

    applyCropButton?.addEventListener('click', async () => {
        if (!cropper || !originalFile) return;

        setCropBusy(true);
        setCropError();

        try {
            const canvas = cropper.getCroppedCanvas({
                width: PROFILE_PHOTO_WIDTH,
                height: PROFILE_PHOTO_HEIGHT,
                fillColor: '#fff',
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });
            const blob = await canvasToBlob(canvas);
            const croppedFile = new File([blob], croppedFileName(originalFile.name), {
                type: 'image/jpeg',
                lastModified: Date.now(),
            });

            replaceFileInput(fileInput, croppedFile);
            renderFile(croppedFile);
            if (removeInput) removeInput.checked = false;
            cropModal.hide();
        } catch (error) {
            setCropError('ไม่สามารถครอปรูปนี้ได้ กรุณาเลือกรูปอื่นหรือลองอีกครั้ง');
        } finally {
            setCropBusy(false);
        }
    });

    useOriginalButton?.addEventListener('click', () => {
        if (originalFile) {
            replaceFileInput(fileInput, originalFile);
            renderFile(originalFile);
            if (removeInput) removeInput.checked = false;
        }

        cropModal.hide();
    });

    editButton?.addEventListener('click', openCropEditor);
    clearButton?.addEventListener('click', clearSelectedFile);

    removeInput?.addEventListener('change', () => {
        if (removeInput.checked) clearSelectedFile();
        render(removeInput.checked ? '' : originalSource);
    });

    window.addEventListener('beforeunload', () => {
        revokeUrl(sourceUrl);
        revokeUrl(previewUrl);
    }, { once: true });
}

export function initPersonnelForms() {
    document.querySelectorAll('[data-personnel-form]').forEach((form) => {
        initProfilePhotoEditor(form);
        initMatchingPositionNumber(form);
        initServiceSummary(form);
    });
}
