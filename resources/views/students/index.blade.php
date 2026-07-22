@extends('layouts.app')

@section('title', 'รายชื่อนักเรียน')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รายชื่อนักเรียน</h1>
        <div class="d-flex flex-wrap gap-2">
            @can('students.export')
                <a href="{{ route('students.export', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id])) }}"
                    class="btn btn-outline-primary d-flex align-items-center gap-2">
                    <i class="bi bi-download"></i>
                    <span>Export CSV</span>
                </a>
            @endcan
            @can('students.import')
                <a href="{{ route('students.import.create') }}" class="btn btn-outline-primary d-flex align-items-center gap-2">
                    <i class="bi bi-upload"></i>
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
                    <i class="bi bi-plus-lg"></i>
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

    <div class="card p-3 mb-3">
        <form method="GET" action="{{ route('students.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">ปีการศึกษา</label>
                <select name="academic_year_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(optional($selectedYear)->id === $year->id)>
                            พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">ค้นหา (เลขประจำตัว/ชื่อ/นามสกุล)</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="ค้นหา...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted" for="class_code_filter">รหัสห้อง</label>
                <input type="text" id="class_code_filter" name="class_code"
                    value="{{ $filters['class_code'] ?? '' }}" class="form-control"
                    inputmode="numeric" maxlength="5" placeholder="101">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small text-muted">เพศ</label>
                <select name="gender" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\Student::SELECTABLE_GENDERS as $gender)
                        <option value="{{ $gender }}" @selected(($filters['gender'] ?? '') === $gender)>{{ \App\Models\Student::genderLabel($gender) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small text-muted">สถานะ</label>
                <select name="status" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \App\Models\StudentEnrollment::statusLabel($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> ค้นหา
                </button>
                <a href="{{ route('students.index', ['academic_year_id' => optional($selectedYear)->id]) }}" class="btn btn-outline-secondary">ล้างตัวกรอง</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><a class="text-decoration-none" href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'student_code', 'direction' => ($filters['sort'] ?? '') === 'student_code' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}">เลขประจำตัวนักเรียน</a></th>
                        <th><a class="text-decoration-none" href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'name', 'direction' => ($filters['sort'] ?? '') === 'name' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}">ชื่อ-นามสกุล</a></th>
                        <th>เพศ</th>
                        <th>ชั้น/ห้อง</th>
                        <th><a class="text-decoration-none" href="{{ route('students.index', array_merge($filters, ['academic_year_id' => optional($selectedYear)->id, 'sort' => 'student_number', 'direction' => ($filters['sort'] ?? '') === 'student_number' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}">เลขที่</a></th>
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
                                    <i class="bi bi-eye"></i> ดูข้อมูล
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลนักเรียน</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">
            {{ $enrollments->links() }}
        </div>
    </div>
@endsection
