@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">แก้ไขข้อมูลนักเรียน</h1>
        <a href="{{ route('students.show', $student) }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4 mb-3">
        <form method="GET" action="{{ route('students.edit', $student) }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">เลือกปีการศึกษาที่จะแก้ไข</label>
                <select name="academic_year_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($enrollments as $enrollment)
                        <option value="{{ $enrollment->academic_year_id }}" @selected($enrollment->academic_year_id === $currentEnrollment->academic_year_id)>
                            พ.ศ. {{ $enrollment->academicYear->year_be }} @if ($enrollment->academicYear->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @if (! $canEdit)
        <div class="alert alert-warning">
            ปีการศึกษานี้ปิดการแก้ไขแล้ว และไม่มีรอบเปิดกรอกข้อมูลย้อนหลังสำหรับท่านในขณะนี้
        </div>
    @endif

    <div class="card p-4">
        <form method="POST" action="{{ route('students.update', $student) }}">
            @csrf
            @method('PUT')

            <h2 class="h6 fw-semibold mb-3">ข้อมูลหลักของนักเรียน</h2>
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="student_code">เลขประจำตัวนักเรียน</label>
                    <input type="text" id="student_code" name="student_code"
                        value="{{ old('student_code', $student->student_code) }}"
                        class="form-control @error('student_code') is-invalid @enderror"
                        inputmode="numeric" pattern="[0-9]{5}" minlength="5" maxlength="5"
                        autocomplete="off" required @disabled(! $canEdit)>
                    @error('student_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">ชื่อหลักปัจจุบัน</label>
                    <input type="text" class="form-control"
                        value="{{ $student->prefix }}{{ $student->first_name }} {{ $student->last_name }}" disabled>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">เพศหลักปัจจุบัน</label>
                    <input type="text" class="form-control" value="{{ \App\Models\Student::genderLabel($student->gender) }}" disabled>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="student_status">สถานะนักเรียน</label>
                    <select id="student_status" name="status"
                        class="form-select @error('status') is-invalid @enderror" required @disabled(! $canEdit)>
                        @foreach (\App\Models\Student::ALLOWED_STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $student->status) === $status)>{{ \App\Models\Student::statusLabel($status) }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <hr class="my-4">
            <h2 class="h6 fw-semibold mb-3">ชื่อที่ใช้ในปีการศึกษา {{ $currentEnrollment->academicYear->year_be }}</h2>
            <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="prefix_snapshot">คำนำหน้าชื่อ</label>
                    <input type="text" id="prefix_snapshot" name="prefix_snapshot"
                        value="{{ old('prefix_snapshot', $currentEnrollment->prefix_snapshot) }}"
                        class="form-control @error('prefix_snapshot') is-invalid @enderror"
                        list="student-prefix-options" maxlength="50" required @disabled(! $canEdit)>
                    <datalist id="student-prefix-options">
                        <option value="เด็กชาย"></option>
                        <option value="เด็กหญิง"></option>
                        <option value="นาย"></option>
                        <option value="นางสาว"></option>
                    </datalist>
                    @error('prefix_snapshot') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="gender_snapshot">เพศ</label>
                    <select id="gender_snapshot" name="gender_snapshot"
                        class="form-select @error('gender_snapshot') is-invalid @enderror" required @disabled(! $canEdit)>
                        @foreach (\App\Models\Student::SELECTABLE_GENDERS as $gender)
                            <option value="{{ $gender }}" @selected(old('gender_snapshot', $currentEnrollment->gender_snapshot) === $gender)>
                                {{ \App\Models\Student::genderLabel($gender) }}
                            </option>
                        @endforeach
                    </select>
                    @error('gender_snapshot') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <label class="form-label" for="first_name_snapshot">ชื่อ</label>
                    <input type="text" id="first_name_snapshot" name="first_name_snapshot"
                        value="{{ old('first_name_snapshot', $currentEnrollment->first_name_snapshot) }}"
                        class="form-control @error('first_name_snapshot') is-invalid @enderror"
                        maxlength="255" required @disabled(! $canEdit)>
                    @error('first_name_snapshot') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <label class="form-label" for="last_name_snapshot">นามสกุล</label>
                    <input type="text" id="last_name_snapshot" name="last_name_snapshot"
                        value="{{ old('last_name_snapshot', $currentEnrollment->last_name_snapshot) }}"
                        class="form-control @error('last_name_snapshot') is-invalid @enderror"
                        maxlength="255" required @disabled(! $canEdit)>
                    @error('last_name_snapshot') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" id="sync_master_identity" name="sync_master_identity" value="1"
                    class="form-check-input" @checked(old('sync_master_identity')) @disabled(! $canEdit)>
                <label class="form-check-label" for="sync_master_identity">ใช้ชื่อและเพศนี้เป็นข้อมูลหลักปัจจุบันของนักเรียนด้วย</label>
            </div>

            <hr class="my-4">
            <h2 class="h6 fw-semibold mb-3">ข้อมูลการลงทะเบียนปีการศึกษา</h2>

            <input type="hidden" id="academic_year_id_fixed" name="academic_year_id" value="{{ $currentEnrollment->academic_year_id }}">

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-3">
                    <label class="form-label">ปีการศึกษา</label>
                    <input type="text" class="form-control" value="พ.ศ. {{ $currentEnrollment->academicYear->year_be }}" disabled>
                </div>

                @include('students._class_group_field', [
                    'fieldIdSuffix' => 'edit',
                    'academicYearSelector' => '#academic_year_id_fixed',
                    'initialClassGroups' => $initialClassGroups,
                    'selectedClassGroupId' => old('class_group_id', $currentEnrollment->class_group_id),
                    'disabled' => ! $canEdit,
                ])

                <div class="col-6 col-md-2">
                    <label class="form-label">เลขที่</label>
                    <input type="number" name="student_number" min="1"
                        max="{{ \App\Models\StudentEnrollment::MAX_STUDENT_NUMBER }}" step="1" inputmode="numeric"
                        value="{{ old('student_number', $currentEnrollment->student_number) }}"
                        class="form-control @error('student_number') is-invalid @enderror" required @disabled(! $canEdit)>
                    @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">สถานะการลงทะเบียน</label>
                    <select name="enrollment_status" class="form-select @error('enrollment_status') is-invalid @enderror" required @disabled(! $canEdit)>
                        @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('enrollment_status', $currentEnrollment->status) === $status)>{{ \App\Models\StudentEnrollment::statusLabel($status) }}</option>
                        @endforeach
                    </select>
                    @error('enrollment_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary" @disabled(! $canEdit)>บันทึก</button>
        </form>
    </div>
@endsection
