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
            @include('students._student_fields', ['student' => $student])

            <hr class="my-4">
            <h2 class="h6 fw-semibold mb-3">ข้อมูลการลงทะเบียนปีการศึกษา</h2>

            <input type="hidden" name="academic_year_id" value="{{ $currentEnrollment->academic_year_id }}">

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-3">
                    <label class="form-label">ปีการศึกษา</label>
                    <input type="text" class="form-control" value="พ.ศ. {{ $currentEnrollment->academicYear->year_be }}" disabled>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">ชั้น</label>
                    <input type="number" name="grade_level" min="1" max="6" value="{{ old('grade_level', $currentEnrollment->classGroup->grade_level) }}" class="form-control @error('grade_level') is-invalid @enderror" required @disabled(! $canEdit)>
                    @error('grade_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">ห้อง</label>
                    <input type="number" name="room_number" min="1" max="99" value="{{ old('room_number', $currentEnrollment->classGroup->room_number) }}" class="form-control @error('room_number') is-invalid @enderror" required @disabled(! $canEdit)>
                    @error('room_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">เลขที่</label>
                    <input type="number" name="student_number" min="1" value="{{ old('student_number', $currentEnrollment->student_number) }}" class="form-control @error('student_number') is-invalid @enderror" @disabled(! $canEdit)>
                    @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">สถานะการลงทะเบียน</label>
                    <select name="enrollment_status" class="form-select @error('enrollment_status') is-invalid @enderror" required @disabled(! $canEdit)>
                        @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('enrollment_status', $currentEnrollment->status) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    @error('enrollment_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary" @disabled(! $canEdit)>บันทึก</button>
        </form>
    </div>
@endsection
