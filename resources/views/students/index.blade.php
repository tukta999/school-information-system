@extends('layouts.app')

@section('title', 'รายชื่อนักเรียน')

@section('content')
    <div data-live-filter data-live-filter-results="studentResults">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h1 class="h4 fw-semibold mb-0">รายชื่อนักเรียน</h1>
            <div class="d-flex flex-wrap gap-2">
                @can('students.export')
                    <a href="{{ route('students.export', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id])) }}"
                       data-live-filter-sync-url="{{ route('students.export', ['academic_year_id' => optional($selectedYear)->id]) }}"
                       class="btn btn-outline-primary d-flex align-items-center gap-2">
                        <i class="bi bi-download" aria-hidden="true"></i>
                        <span>Export CSV</span>
                    </a>
                @endcan
                @can('students.import')
                    <a href="{{ route('students.import.create') }}" class="btn btn-outline-primary d-flex align-items-center gap-2">
                        <i class="bi bi-upload" aria-hidden="true"></i>
                        <span>นำเข้าไฟล์</span>
                    </a>
                @endcan
                @can('students.promote')
                    <a href="{{ route('students.promotions.create') }}" class="btn btn-outline-primary d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-up-right-square" aria-hidden="true"></i>
                        <span>เตรียมเลื่อนชั้น</span>
                    </a>
                @endcan
                @can('students.manage')
                    <a href="{{ route('students.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>เพิ่มนักเรียน</span>
                    </a>
                @endcan
            </div>
        </div>

        @if ($invalidStudentCodes->isNotEmpty())
            <div class="alert alert-warning" role="alert">
                <div class="fw-semibold">พบเลขประจำตัวเดิมที่ไม่ใช่ตัวเลข 5 หลัก {{ $invalidStudentCodes->count() }} รายการ</div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    @foreach ($invalidStudentCodes->take(10) as $invalidStudent)
                        <a href="{{ route('students.show', $invalidStudent) }}" class="alert-link">{{ $invalidStudent->student_code }}</a>
                    @endforeach
                    @if ($invalidStudentCodes->count() > 10)
                        <span>และอีก {{ $invalidStudentCodes->count() - 10 }} รายการ</span>
                    @endif
                </div>
            </div>
        @endif

        <section class="live-filter-bar mb-3" aria-label="ตัวกรองรายชื่อนักเรียน">
            <form method="GET" action="{{ route('students.index') }}" class="row g-2 align-items-end"
                  role="search" data-live-filter-form>
                <div class="col-12 col-md-4 col-xl-2">
                    <label for="student-academic-year-filter" class="form-label">ปีการศึกษา</label>
                    <select id="student-academic-year-filter" name="academic_year_id" class="form-select"
                            data-live-filter-control
                            data-live-filter-default="{{ optional($selectedYear)->id }}">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected(optional($selectedYear)->id === $year->id)>
                                พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-8 col-xl-4">
                    <label for="student-search" class="form-label">เลขประจำตัว ชื่อ หรือนามสกุล</label>
                    <div class="live-filter-search-control">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="student-search" name="q" value="{{ $filters['q'] ?? '' }}"
                               class="form-control" placeholder="พิมพ์เพื่อค้นหา" autocomplete="off"
                               data-live-filter-query data-live-filter-primary-query>
                        <button type="button" class="live-filter-clear-query d-none"
                                data-live-filter-clear-query title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="class_code_filter" class="form-label">รหัสห้อง</label>
                    <input type="text" id="class_code_filter" name="class_code"
                           value="{{ $filters['class_code'] ?? '' }}" class="form-control"
                           inputmode="numeric" maxlength="5" placeholder="เช่น 101" data-live-filter-query>
                </div>
                <div class="col-6 col-md-4 col-xl-1">
                    <label for="student-gender-filter" class="form-label">เพศ</label>
                    <select id="student-gender-filter" name="gender" class="form-select" data-live-filter-control>
                        <option value="">ทั้งหมด</option>
                        @foreach (\App\Models\Student::SELECTABLE_GENDERS as $gender)
                            <option value="{{ $gender }}" @selected(($filters['gender'] ?? '') === $gender)>
                                {{ \App\Models\Student::genderLabel($gender) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="student-status-filter" class="form-label">สถานะ</label>
                    <select id="student-status-filter" name="status" class="form-select" data-live-filter-control>
                        <option value="">ทั้งหมด</option>
                        @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                {{ \App\Models\StudentEnrollment::statusLabel($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-1 live-filter-actions">
                    <button type="button" class="btn btn-outline-secondary d-none" data-live-filter-clear
                            title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span class="d-xl-none">ล้าง</span>
                    </button>
                    <noscript>
                        <button type="submit" class="btn btn-primary">ค้นหา</button>
                    </noscript>
                </div>
            </form>
            <div class="live-filter-feedback">
                <span data-live-filter-status role="status" aria-live="polite" aria-atomic="true">
                    {{ $enrollments->total() > 0 ? 'พบ '.number_format($enrollments->total()).' รายการ' : 'ไม่พบรายการที่ตรงกับตัวกรอง' }}
                </span>
            </div>
        </section>

        <section id="studentResults" class="card overflow-hidden" data-live-filter-results
                 data-result-count="{{ $enrollments->total() }}" aria-live="polite">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>
                                <a class="sort-link {{ ($filters['sort'] ?? '') === 'student_code' ? 'active' : '' }}"
                                   data-live-filter-link
                                   href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'student_code', 'direction' => ($filters['sort'] ?? '') === 'student_code' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}">
                                    <span>เลขประจำตัวนักเรียน</span>
                                    <i class="bi {{ ($filters['sort'] ?? '') === 'student_code' ? (($filters['direction'] ?? '') === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up' }}" aria-hidden="true"></i>
                                </a>
                            </th>
                            <th>
                                <a class="sort-link {{ ($filters['sort'] ?? '') === 'name' ? 'active' : '' }}"
                                   data-live-filter-link
                                   href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'name', 'direction' => ($filters['sort'] ?? '') === 'name' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}">
                                    <span>ชื่อ-นามสกุล</span>
                                    <i class="bi {{ ($filters['sort'] ?? '') === 'name' ? (($filters['direction'] ?? '') === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up' }}" aria-hidden="true"></i>
                                </a>
                            </th>
                            <th>เพศ</th>
                            <th>ชั้น/ห้อง</th>
                            <th>
                                <a class="sort-link {{ ! in_array(($filters['sort'] ?? 'student_number'), ['student_code', 'name'], true) ? 'active' : '' }}"
                                   data-live-filter-link
                                   href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'student_number', 'direction' => ($filters['sort'] ?? 'student_number') === 'student_number' && ($filters['direction'] ?? 'asc') === 'asc' ? 'desc' : 'asc'])) }}">
                                    <span>เลขที่</span>
                                    <i class="bi {{ ($filters['sort'] ?? 'student_number') === 'student_number' ? (($filters['direction'] ?? 'asc') === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up' }}" aria-hidden="true"></i>
                                </a>
                            </th>
                            <th>สถานะ</th>
                            <th class="text-end">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td>{{ $enrollment->student->student_code }}</td>
                                <td>{{ $enrollment->prefix_snapshot }}{{ $enrollment->first_name_snapshot }} {{ $enrollment->last_name_snapshot }}</td>
                                <td>{{ \App\Models\Student::genderLabel($enrollment->gender_snapshot) }}</td>
                                <td>{{ $enrollment->classGroup->displayName() }}</td>
                                <td>{{ $enrollment->student_number }}</td>
                                <td><span class="badge text-bg-light border">{{ \App\Models\StudentEnrollment::statusLabel($enrollment->status) }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('students.show', $enrollment->student) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        <span>ดูข้อมูล</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-person-x fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
                                    ไม่พบข้อมูลนักเรียน
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($enrollments->hasPages())
                <div class="px-3 py-2 border-top">
                    {{ $enrollments->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
