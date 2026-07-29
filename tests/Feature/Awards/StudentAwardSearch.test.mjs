import assert from 'node:assert/strict';
import test from 'node:test';

const elements = new Map();

globalThis.document = {
    addEventListener() {},
    getElementById(id) {
        return elements.get(id) ?? null;
    },
    querySelectorAll() {
        return [];
    },
};

globalThis.window = {
    addEventListener() {},
    history: {
        pushState() {},
    },
    location: {
        href: 'http://localhost/awards/students',
        pathname: '/awards/students',
        search: '',
    },
};

const {
    StudentAwardSearch,
    initAwardLevelOtherToggle,
} = await import('../../../resources/js/awards.js');

function fakeClassList(initial = []) {
    const classes = new Set(initial);

    return {
        contains(name) {
            return classes.has(name);
        },
        toggle(name, force) {
            const enabled = force ?? !classes.has(name);
            if (enabled) {
                classes.add(name);
            } else {
                classes.delete(name);
            }
            return enabled;
        },
    };
}

function fakeElement(value = '', options = null) {
    const handlers = {};

    return {
        value,
        ...(options ? { options: options.map(option => ({ value: option })) } : {}),
        classList: fakeClassList(),
        style: {},
        handlers,
        addEventListener(type, handler) {
            handlers[type] = handler;
        },
    };
}

function makeSearch() {
    elements.clear();
    window.location.href = 'http://localhost/awards/students';
    window.location.pathname = '/awards/students';
    window.location.search = '';

    const form = fakeElement();
    const container = fakeElement();
    const status = fakeElement();
    status.classList = fakeClassList(['d-none', 'text-muted']);
    status.textContent = '';

    const query = fakeElement('');
    const clear = fakeElement();
    const academicYear = fakeElement('10', ['all', '10', '11']);
    const organizationalUnit = fakeElement('', ['', '20']);
    const awardLevel = fakeElement('', ['', 'school', 'national']);
    const perPage = fakeElement('20', ['10', '20', '50']);

    elements.set('studentAwardFilterForm', form);
    elements.set('awardsTableContainer', container);
    elements.set('searchStatusMessage', status);
    elements.set('filterQuery', query);
    elements.set('clearQueryBtn', clear);
    elements.set('filterAcademicYear', academicYear);
    elements.set('filterOrgUnit', organizationalUnit);
    elements.set('filterAwardLevel', awardLevel);
    elements.set('filterPerPage', perPage);

    const search = new StudentAwardSearch({
        dataset: { searchUrl: 'http://localhost/awards/students' },
    });

    return { search, status, query, academicYear, perPage };
}

test('search status is shown, marked as an error, and cleared', () => {
    const { search, status } = makeSearch();

    search._setStatus('กำลังค้นหา...');
    assert.equal(status.textContent, 'กำลังค้นหา...');
    assert.equal(status.classList.contains('d-none'), false);
    assert.equal(status.classList.contains('text-muted'), true);

    search._setStatus('เกิดข้อผิดพลาด', true);
    assert.equal(status.classList.contains('text-danger'), true);
    assert.equal(status.classList.contains('text-muted'), false);

    search._setStatus('');
    assert.equal(status.classList.contains('d-none'), true);
});

test('a one-character query triggers the debounced search', async () => {
    const { search, query } = makeSearch();
    const calls = [];
    search.search = (...args) => calls.push(args);

    query.value = 'ก';
    query.handlers.input({ isComposing: false });
    await new Promise(resolve => setTimeout(resolve, 500));

    assert.deepEqual(calls, [[1, { historyMode: 'replace' }]]);
});

test('loading browser history restores defaults without pushing new history', () => {
    const { search, query, academicYear, perPage } = makeSearch();
    const calls = [];
    search.search = (...args) => calls.push(args);

    query.value = 'ข้อมูลใหม่';
    academicYear.value = 'all';
    perPage.value = '50';

    search._loadFromUrl();

    assert.equal(query.value, '');
    assert.equal(academicYear.value, '10');
    assert.equal(perPage.value, '20');
    assert.deepEqual(calls, [[1, { historyMode: 'none' }]]);
});

test('all academic years remains an explicit query parameter', () => {
    const { search } = makeSearch();
    const OriginalFormData = globalThis.FormData;

    globalThis.FormData = class {
        entries() {
            return [
                ['academic_year_id', 'all'],
                ['per_page', '20'],
            ][Symbol.iterator]();
        }
    };

    try {
        const params = search._buildParams(1);
        assert.equal(params.get('academic_year_id'), 'all');
    } finally {
        globalThis.FormData = OriginalFormData;
    }
});

test('custom school award fields trigger automatic searches', () => {
    elements.clear();

    const form = fakeElement();
    const container = fakeElement();
    const status = fakeElement();
    const query = fakeElement('');
    const clear = fakeElement();
    const academicYear = fakeElement('10', ['10', '11']);
    const awardLevel = fakeElement('', ['', 'school', 'national']);

    elements.set('schoolForm', form);
    elements.set('schoolResults', container);
    elements.set('schoolStatus', status);
    elements.set('schoolQuery', query);
    elements.set('schoolClear', clear);
    elements.set('schoolYear', academicYear);
    elements.set('schoolLevel', awardLevel);

    const search = new StudentAwardSearch({
        dataset: {
            searchUrl: 'http://localhost/awards/school',
            formId: 'schoolForm',
            resultsId: 'schoolResults',
            statusId: 'schoolStatus',
            queryId: 'schoolQuery',
            clearId: 'schoolClear',
            fieldMap: JSON.stringify({
                q: 'schoolQuery',
                academic_year_id: 'schoolYear',
                award_level: 'schoolLevel',
            }),
            changeFields: 'schoolYear,schoolLevel',
        },
    });
    const calls = [];
    search.search = page => calls.push(page);

    academicYear.handlers.change();
    awardLevel.handlers.change();

    assert.deepEqual(search.fieldMap, {
        q: 'schoolQuery',
        academic_year_id: 'schoolYear',
        award_level: 'schoolLevel',
    });
    assert.deepEqual(calls, [1, 1]);
});

test('student award other-level field follows the selected level', () => {
    elements.clear();

    const form = fakeElement();
    const select = fakeElement('other');
    const wrap = fakeElement();

    elements.set('studentAwardForm', form);
    elements.set('awardLevelSelect', select);
    elements.set('awardLevelOtherWrap', wrap);

    initAwardLevelOtherToggle();
    assert.equal(wrap.style.display, '');

    select.value = 'school';
    select.handlers.change();
    assert.equal(wrap.style.display, 'none');
});

test('other-level toggle ignores non-student award forms', () => {
    elements.clear();

    const select = fakeElement('other');
    const wrap = fakeElement();

    elements.set('awardLevelSelect', select);
    elements.set('awardLevelOtherWrap', wrap);

    initAwardLevelOtherToggle();

    assert.equal(select.handlers.change, undefined);
    assert.equal(wrap.style.display, undefined);
});
