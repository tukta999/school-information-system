import flatpickr from 'flatpickr';
import { Thai } from 'flatpickr/dist/l10n/th.js';

const BE_OFFSET = 543;
const BE_YEAR_THRESHOLD = 2400;

function toGregorianYear(value) {
    const year = Number.parseInt(value, 10);

    if (!Number.isFinite(year)) return null;

    return year >= BE_YEAR_THRESHOLD ? year - BE_OFFSET : year;
}

function bindCalendarYearInput(fp, yearInput) {
    if (yearInput.dataset.beDatepickerBound === 'true') return;

    const normalizeYear = () => {
        const gregorianYear = toGregorianYear(yearInput.value);

        if (gregorianYear !== null && gregorianYear !== Number.parseInt(yearInput.value, 10)) {
            yearInput.value = String(gregorianYear);
        }
    };

    yearInput.addEventListener('input', normalizeYear, true);
    yearInput.addEventListener('change', () => {
        normalizeYear();

        const gregorianYear = Number.parseInt(yearInput.value, 10);
        if (Number.isFinite(gregorianYear)) {
            fp.changeYear(gregorianYear);
        }

        renderCalendarYears(fp);
    }, true);

    yearInput.dataset.beDatepickerBound = 'true';
}

function renderCalendarYears(fp) {
    fp.yearElements?.forEach((yearInput) => {
        bindCalendarYearInput(fp, yearInput);

        const gregorianYear = toGregorianYear(yearInput.value);
        if (gregorianYear !== null) {
            yearInput.value = String(gregorianYear + BE_OFFSET);
        }

        if (fp.config.minDate) {
            yearInput.min = String(fp.config.minDate.getFullYear() + BE_OFFSET);
        } else {
            yearInput.removeAttribute('min');
        }

        if (fp.config.maxDate) {
            yearInput.max = String(fp.config.maxDate.getFullYear() + BE_OFFSET);
        } else {
            yearInput.removeAttribute('max');
        }
    });
}

function dateConstraint(input, attribute) {
    return input.getAttribute(attribute) || null;
}

function connectVisibleInputLabel(input, altInput) {
    if (!input.id || !altInput) return () => {};

    const displayId = `${input.id}-display`;
    const labels = [...document.querySelectorAll('label[for]')]
        .filter((label) => label.htmlFor === input.id);

    altInput.id = displayId;
    labels.forEach((label) => {
        label.htmlFor = displayId;
    });

    return () => {
        labels.forEach((label) => {
            if (label.htmlFor === displayId) label.htmlFor = input.id;
        });
    };
}

export function initBEDatepickers() {
    document.querySelectorAll('[data-be-datepicker]').forEach((input) => {
        const enableTime = input.dataset.enableTime === 'true';
        const dateFormat = enableTime ? 'Y-m-d\\TH:i' : 'Y-m-d';
        const altFormat = enableTime ? 'd/m/Y H:i' : 'd/m/Y';
        let constraintObserver;
        let restoreLabels = () => {};

        const fp = flatpickr(input, {
            dateFormat,
            altInput: true,
            altFormat,
            locale: Thai,
            allowInput: false,
            time_24hr: true,
            enableTime,
            disableMobile: true,
            minDate: dateConstraint(input, 'min'),
            maxDate: dateConstraint(input, 'max'),
            formatDate(date, format) {
                const formatted = flatpickr.formatDate(date, format, Thai);

                if (format !== altFormat) return formatted;

                return formatted.replace(
                    String(date.getFullYear()),
                    String(date.getFullYear() + BE_OFFSET),
                );
            },

            onReady(_, __, instance) {
                restoreLabels = connectVisibleInputLabel(input, instance.altInput);
                instance.altInput.placeholder = enableTime
                    ? 'วว/ดด/ปปปป ชช:นน'
                    : 'วว/ดด/ปปปป';
                renderCalendarYears(instance);
            },
            onOpen(_, __, instance) {
                renderCalendarYears(instance);
            },
            onMonthChange(_, __, instance) {
                renderCalendarYears(instance);
            },
            onYearChange(_, __, instance) {
                renderCalendarYears(instance);
            },
            onDestroy() {
                constraintObserver?.disconnect();
                restoreLabels();
            },
        });

        constraintObserver = new MutationObserver(() => {
            fp.set({
                minDate: dateConstraint(input, 'min'),
                maxDate: dateConstraint(input, 'max'),
            });
            renderCalendarYears(fp);
        });
        constraintObserver.observe(input, {
            attributes: true,
            attributeFilter: ['min', 'max'],
        });
    });
}
