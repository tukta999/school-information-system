@extends('layouts.app')

@section('title', 'รายละเอียดนักเรียน')

@section('content')
    @php
        $enrollmentErrorFields = ['academic_year_id', 'class_group_id', 'student_number', 'status'];
        $hasEnrollmentErrors = collect($enrollmentErrorFields)->contains(fn ($field) => $errors->has($field));
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">รายละเอียดนักเรียน</h1>
        <a href="{{ route('students.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4 mb-3">
        <div class="row g-3">
            <div class="col-12 col-md-3">
                <div class="text-muted small">เลขประจำตัวนักเรียน</div>
                <div class="fw-semibold">{{ $student->student_code }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="text-muted small">ชื่อ-นามสกุล</div>
                <div class="fw-semibold">{{ $student->prefix }}{{ $student->first_name }} {{ $student->last_name }}</div>
            </div>
            <div class="col-6 col-md-2">
                <div class="text-muted small">เพศหลักปัจจุบัน</div>
                <div class="fw-semibold">{{ \App\Models\Student::genderLabel($student->gender) }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">สถานะ</div>
                <div><span class="badge text-bg-light border">{{ \App\Models\Student::statusLabel($student->status) }}</span></div>
            </div>
        </div>

        @can('students.manage')
            <div class="mt-3 d-flex gap-2">
                <a href="{{ route('students.edit', $student) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> แก้ไข
                </a>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    data-confirm-modal
                    data-confirm-title="ยืนยันการเปลี่ยนสถานะ"
                    data-confirm-message="ต้องการเปลี่ยนสถานะนักเรียนคนนี้เป็น {{ $student->status === \App\Models\Student::STATUS_ACTIVE ? \App\Models\Student::statusLabel(\App\Models\Student::STATUS_INACTIVE) : \App\Models\Student::statusLabel(\App\Models\Student::STATUS_ACTIVE) }} หรือไม่"
                    data-confirm-action="{{ route('students.toggle-status', $student) }}"
                    data-confirm-method="PATCH">
                    <i class="bi bi-toggle-off"></i> เปลี่ยนสถานะ
                </button>
            </div>
        @endcan
    </div>

    <div class="card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h6 fw-semibold mb-0">ประวัติการลงทะเบียนตามปีการศึกษา</h2>
            @can('students.manage')
                @if ($availableYears->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addEnrollmentModal">
                        <i class="bi bi-plus-lg"></i> เพิ่มปีการศึกษาใหม่
                    </button>
                @endif
            @endcan
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ปีการศึกษา</th>
                        <th>ชื่อ-นามสกุล (ในปีนั้น)</th>
                        <th>เพศ</th>
                        <th>ชั้น/ห้อง</th>
                        <th>เลขที่</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enrollments as $enrollment)
                        <tr>
                            <td>
                                พ.ศ. {{ $enrollment->academicYear->year_be }}
                                @if ($enrollment->academicYear->isClosed())
                                    <span class="badge text-bg-secondary">ปิดแล้ว</span>
                                @endif
                            </td>
                            <td>{{ $enrollment->prefix_snapshot }}{{ $enrollment->first_name_snapshot }} {{ $enrollment->last_name_snapshot }}</td>
                            <td>{{ \App\Models\Student::genderLabel($enrollment->gender_snapshot) }}</td>
                            <td>{{ $enrollment->classGroup->displayName() }}</td>
                            <td>{{ $enrollment->student_number }}</td>
                            <td><span class="badge text-bg-light border">{{ \App\Models\StudentEnrollment::statusLabel($enrollment->status) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">ยังไม่มีข้อมูลการลงทะเบียน</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('students.manage')
        @if ($availableYears->isNotEmpty())
            <div class="modal fade" id="addEnrollmentModal" tabindex="-1" aria-hidden="true"
                @if ($hasEnrollmentErrors) data-modal-show-on-load @endif>
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('students.enrollments.store', $student) }}">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">เพิ่มปีการศึกษาใหม่</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">ปีการศึกษา</label>
                                    <select name="academic_year_id" id="add_enrollment_academic_year_id"
                                        class="form-select @error('academic_year_id') is-invalid @enderror" required>
                                        <option value="">-- เลือกปีการศึกษา --</option>
                                        @foreach ($availableYears as $year)
                                            <option value="{{ $year->id }}" @selected((int) $selectedEnrollmentYearId === (int) $year->id)>
                                                พ.ศ. {{ $year->year_be }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="row g-3">
                                    @include('students._class_group_field', [
                                        'fieldIdSuffix' => 'show',
                                        'academicYearSelector' => '#add_enrollment_academic_year_id',
                                        'initialClassGroups' => $initialEnrollmentClassGroups,
                                        'selectedClassGroupId' => old('class_group_id'),
                                    ])
                                    <div class="col-4">
                                        <label class="form-label">เลขที่</label>
                                        <input type="number" name="student_number" min="1"
                                            max="{{ \App\Models\StudentEnrollment::MAX_STUDENT_NUMBER }}" step="1" inputmode="numeric"
                                            value="{{ old('student_number') }}" class="form-control @error('student_number') is-invalid @enderror" required>
                                        @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">สถานะการลงทะเบียน</label>
                                    <select name="status" class="form-select" required>
                                        @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                                            <option value="{{ $status }}" @selected(old('status', \App\Models\StudentEnrollment::STATUS_ENROLLED) === $status)>{{ \App\Models\StudentEnrollment::statusLabel($status) }}</option>
                                        @endforeach
                                    </select>
                                    @error('status') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                                <button type="submit" class="btn btn-primary">บันทึก</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endcan
@endsection
